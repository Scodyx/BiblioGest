<?php

namespace App\Tests\Functional;

use App\Entity\Adherent;
use App\Entity\Emprunt;
use App\Entity\Livre;
use App\Entity\User;
use App\Repository\EmpruntRepository;
use App\Service\EmpruntManager;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Tools\SchemaTool;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

class AdminEmpruntTest extends WebTestCase
{
    private KernelBrowser $client;
    private EntityManagerInterface $entityManager;
    private EmpruntRepository $empruntRepository;
    private User $admin;

    protected function setUp(): void
    {
        $this->client = static::createClient();
        $this->client->disableReboot();
        $container = static::getContainer();
        $this->entityManager = $container->get(EntityManagerInterface::class);
        $this->empruntRepository = $container->get(EmpruntRepository::class);

        $schemaManager = $this->entityManager->getConnection()->createSchemaManager();
        if (!$schemaManager->tablesExist(['user', 'livre', 'adherent', 'emprunt'])) {
            (new SchemaTool($this->entityManager))->createSchema(
                $this->entityManager->getMetadataFactory()->getAllMetadata()
            );
        }

        $this->entityManager->getConnection()->beginTransaction();
        $this->admin = (new User())
            ->setEmail('admin-emprunt-'.bin2hex(random_bytes(6)).'@bibliogest.fr')
            ->setRoles(['ROLE_ADMIN']);
        $hasher = $container->get(UserPasswordHasherInterface::class);
        $this->admin->setPassword($hasher->hashPassword($this->admin, 'Admin123!'));
        $this->entityManager->persist($this->admin);
        $this->entityManager->flush();
    }

    protected function tearDown(): void
    {
        if (isset($this->entityManager) && $this->entityManager->getConnection()->isTransactionActive()) {
            $this->entityManager->getConnection()->rollBack();
        }

        parent::tearDown();
    }

    public function testAnonymousVisitorIsRedirectedToLogin(): void
    {
        $this->client->request('GET', '/admin/emprunts');
        self::assertResponseRedirects('/login');
    }

    public function testAdministratorCanAccessLoanList(): void
    {
        $this->authenticateAdmin();
        $this->client->request('GET', '/admin/emprunts');
        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('main h1', 'Gestion des emprunts');
    }

    public function testCreationFormOnlyContainsBookAndMemberBusinessFields(): void
    {
        $this->createLivre();
        $this->createAdherent();
        $this->authenticateAdmin();
        $this->client->request('GET', '/admin/emprunts/nouveau');

        self::assertResponseIsSuccessful();
        self::assertSelectorExists('[name="nouvel_emprunt[livre]"]');
        self::assertSelectorExists('[name="nouvel_emprunt[adherent]"]');
        foreach (['dateEmprunt', 'dateRetourPrevue', 'dateRetourEffective', 'disponible'] as $champ) {
            self::assertSelectorNotExists('[name="nouvel_emprunt['.$champ.']"]');
        }
    }

    public function testOnlyAvailableBooksAreOfferedAndUnavailableBookCannotBeSubmitted(): void
    {
        $disponible = $this->createLivre('Livre disponible');
        $indisponible = $this->createLivre('Livre indisponible', false);
        $adherent = $this->createAdherent();
        $this->authenticateAdmin();
        $this->client->request('GET', '/admin/emprunts/nouveau');

        self::assertSelectorExists('#nouvel_emprunt_livre option[value="'.$disponible->getId().'"]');
        self::assertSelectorNotExists('#nouvel_emprunt_livre option[value="'.$indisponible->getId().'"]');

        $this->client->request('POST', '/admin/emprunts/nouveau', [
            'nouvel_emprunt' => [
                'livre' => (string) $indisponible->getId(),
                'adherent' => (string) $adherent->getId(),
            ],
        ]);
        self::assertResponseStatusCodeSame(422);
        self::assertSame(0, $this->empruntRepository->count([]));
    }

    public function testLoanCreationSetsDatesAndMakesBookUnavailable(): void
    {
        $livre = $this->createLivre();
        $adherent = $this->createAdherent();
        $this->authenticateAdmin();
        $crawler = $this->client->request('GET', '/admin/emprunts/nouveau');
        $form = $crawler->selectButton('Enregistrer l’emprunt')->form([
            'nouvel_emprunt[livre]' => (string) $livre->getId(),
            'nouvel_emprunt[adherent]' => (string) $adherent->getId(),
        ]);

        $this->client->submit($form);

        self::assertResponseRedirects('/admin/emprunts');
        $emprunt = $this->empruntRepository->findOneBy(['livre' => $livre]);
        self::assertNotNull($emprunt);
        self::assertInstanceOf(\DateTimeImmutable::class, $emprunt->getDateEmprunt());
        self::assertSame(14 * 24 * 60 * 60, $emprunt->getDateRetourPrevue()->getTimestamp() - $emprunt->getDateEmprunt()->getTimestamp());
        self::assertFalse($emprunt->getLivre()->isDisponible());
    }

    public function testListDisplaysLoansNewestFirst(): void
    {
        $adherent = $this->createAdherent();
        $ancien = $this->createEmprunt($this->createLivre('Livre ancien'), $adherent, new \DateTimeImmutable('-5 days'));
        $recent = $this->createEmprunt($this->createLivre('Livre récent'), $adherent, new \DateTimeImmutable('-1 day'));
        self::assertNotSame($ancien->getId(), $recent->getId());
        $this->authenticateAdmin();

        $this->client->request('GET', '/admin/emprunts');

        self::assertResponseIsSuccessful();
        $contenu = $this->client->getResponse()->getContent();
        self::assertIsString($contenu);
        self::assertLessThan(strpos($contenu, 'Livre ancien'), strpos($contenu, 'Livre récent'));
    }

    public function testReturnByGetIsImpossible(): void
    {
        $emprunt = $this->createEmprunt($this->createLivre(), $this->createAdherent());
        $this->authenticateAdmin();
        $this->client->request('GET', '/admin/emprunts/'.$emprunt->getId().'/retour');
        self::assertResponseStatusCodeSame(405);
    }

    public function testValidReturnSetsDateMakesBookAvailableAndSecondReturnIsRefused(): void
    {
        $livre = $this->createLivre();
        $emprunt = $this->createEmprunt($livre, $this->createAdherent());
        $livre->setDisponible(false);
        $this->entityManager->flush();
        $this->authenticateAdmin();
        $crawler = $this->client->request('GET', '/admin/emprunts/'.$emprunt->getId());
        $form = $crawler->selectButton('Enregistrer le retour')->form();
        $token = $form->get('_token')->getValue();

        $this->client->submit($form);
        self::assertResponseRedirects('/admin/emprunts');
        $empruntRetourne = static::getContainer()->get(EmpruntRepository::class)->find($emprunt->getId());
        self::assertNotNull($empruntRetourne);
        self::assertNotNull($empruntRetourne->getDateRetourEffective());
        self::assertTrue($empruntRetourne->getLivre()->isDisponible());
        $premiereDate = $empruntRetourne->getDateRetourEffective();

        $this->client->request('POST', '/admin/emprunts/'.$emprunt->getId().'/retour', ['_token' => $token]);
        self::assertResponseRedirects('/admin/emprunts');
        $apresSecondRetour = static::getContainer()->get(EmpruntRepository::class)->find($emprunt->getId());
        self::assertNotNull($apresSecondRetour);
        self::assertSame($premiereDate->getTimestamp(), $apresSecondRetour->getDateRetourEffective()?->getTimestamp());
        $this->client->followRedirect();
        self::assertSelectorTextContains('body', 'déjà été retourné');
    }

    public function testInvalidCsrfTokenDoesNotReturnLoan(): void
    {
        $livre = $this->createLivre();
        $emprunt = $this->createEmprunt($livre, $this->createAdherent());
        $livre->setDisponible(false);
        $this->entityManager->flush();
        $this->authenticateAdmin();

        $this->client->request('POST', '/admin/emprunts/'.$emprunt->getId().'/retour', [
            '_token' => 'jeton-invalide',
        ]);

        self::assertResponseRedirects('/admin/emprunts');
        self::assertNull($emprunt->getDateRetourEffective());
        self::assertFalse($livre->isDisponible());
    }

    private function authenticateAdmin(): void
    {
        $this->client->loginUser($this->admin);
    }

    private function createLivre(string $titre = 'Livre de test', bool $disponible = true): Livre
    {
        $livre = (new Livre())
            ->setTitre($titre)
            ->setAuteur('Auteur test')
            ->setIsbn('980'.str_pad((string) random_int(0, 9999999999), 10, '0', STR_PAD_LEFT))
            ->setAnneePublication(2020)
            ->setCategorie('Roman')
            ->setDisponible($disponible);
        $this->entityManager->persist($livre);
        $this->entityManager->flush();

        return $livre;
    }

    private function createAdherent(): Adherent
    {
        $adherent = (new Adherent())
            ->setNom('Nom test')
            ->setPrenom('Prénom test')
            ->setEmail('emprunt-'.bin2hex(random_bytes(6)).'@bibliogest.fr')
            ->setNumeroAdherent('EMP-'.bin2hex(random_bytes(5)));
        $this->entityManager->persist($adherent);
        $this->entityManager->flush();

        return $adherent;
    }

    private function createEmprunt(
        Livre $livre,
        Adherent $adherent,
        ?\DateTimeImmutable $dateEmprunt = null,
    ): Emprunt {
        $emprunt = static::getContainer()->get(EmpruntManager::class)->emprunter($livre, $adherent);
        if ($dateEmprunt !== null) {
            $emprunt->setDateEmprunt($dateEmprunt);
            $emprunt->setDateRetourPrevue($dateEmprunt->modify('+14 days'));
            $this->entityManager->flush();
        }

        return $emprunt;
    }
}
