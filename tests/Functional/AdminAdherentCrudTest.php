<?php

namespace App\Tests\Functional;

use App\Entity\Adherent;
use App\Entity\Emprunt;
use App\Entity\Livre;
use App\Entity\User;
use App\Repository\AdherentRepository;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Tools\SchemaTool;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

class AdminAdherentCrudTest extends WebTestCase
{
    private KernelBrowser $client;
    private EntityManagerInterface $entityManager;
    private AdherentRepository $adherentRepository;
    private User $admin;

    protected function setUp(): void
    {
        $this->client = static::createClient();
        $this->client->disableReboot();
        $container = static::getContainer();
        $this->entityManager = $container->get(EntityManagerInterface::class);
        $this->adherentRepository = $container->get(AdherentRepository::class);

        $schemaManager = $this->entityManager->getConnection()->createSchemaManager();
        if (!$schemaManager->tablesExist(['user', 'livre', 'adherent', 'emprunt'])) {
            (new SchemaTool($this->entityManager))->createSchema(
                $this->entityManager->getMetadataFactory()->getAllMetadata()
            );
        }

        $this->entityManager->getConnection()->beginTransaction();

        $this->admin = (new User())
            ->setEmail('admin-adherent-'.bin2hex(random_bytes(6)).'@bibliogest.fr')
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
        $this->client->request('GET', '/admin/adherents');

        self::assertResponseRedirects('/login');
    }

    public function testAdministratorCanAccessMemberList(): void
    {
        $this->authenticateAdmin();
        $this->client->request('GET', '/admin/adherents');

        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('main h1', 'Gestion des adhérents');
    }

    public function testAdministratorCreatesMemberWithAutomaticRegistrationDateAndNoDateField(): void
    {
        $this->authenticateAdmin();
        $crawler = $this->client->request('GET', '/admin/adherents/nouveau');

        self::assertResponseIsSuccessful();
        self::assertSelectorNotExists('[name="adherent[dateInscription]"]');

        $email = $this->uniqueEmail();
        $numero = $this->uniqueNumero();
        $form = $crawler->selectButton('Enregistrer')->form([
            'adherent[nom]' => 'Martin',
            'adherent[prenom]' => 'Alice',
            'adherent[email]' => $email,
            'adherent[numeroAdherent]' => $numero,
        ]);
        $this->client->submit($form);

        self::assertResponseRedirects('/admin/adherents');
        $adherent = $this->adherentRepository->findOneBy(['email' => $email]);
        self::assertNotNull($adherent);
        self::assertInstanceOf(\DateTimeImmutable::class, $adherent->getDateInscription());
    }

    public function testAdministratorEditsMember(): void
    {
        $adherent = $this->createAdherent('Nom initial');
        $this->authenticateAdmin();
        $crawler = $this->client->request('GET', '/admin/adherents/'.$adherent->getId().'/modifier');
        $form = $crawler->selectButton('Modifier')->form([
            'adherent[nom]' => 'Nom modifié',
        ]);

        $this->client->submit($form);

        self::assertResponseRedirects('/admin/adherents');
        $adherentModifie = static::getContainer()->get(AdherentRepository::class)->find($adherent->getId());
        self::assertNotNull($adherentModifie);
        self::assertSame('Nom modifié', $adherentModifie->getNom());
    }

    public function testMemberShowDisplaysHistoryNewestFirstAndStatuses(): void
    {
        $adherent = $this->createAdherent();
        $this->createLoan($adherent, 'Livre ancien retourné', new \DateTimeImmutable('-10 days'), new \DateTimeImmutable('-5 days'));
        $this->createLoan($adherent, 'Livre récent en cours', new \DateTimeImmutable('-1 day'), null, new \DateTimeImmutable('+10 days'));
        $this->createLoan($adherent, 'Livre intermédiaire en retard', new \DateTimeImmutable('-5 days'), null, new \DateTimeImmutable('-1 day'));
        $this->authenticateAdmin();

        $this->client->request('GET', '/admin/adherents/'.$adherent->getId());

        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('body', 'Retourné');
        self::assertSelectorTextContains('body', 'En cours');
        self::assertSelectorTextContains('body', 'En retard');
        $contenu = $this->client->getResponse()->getContent();
        self::assertIsString($contenu);
        self::assertLessThan(
            strpos($contenu, 'Livre intermédiaire en retard'),
            strpos($contenu, 'Livre récent en cours')
        );
        self::assertLessThan(
            strpos($contenu, 'Livre ancien retourné'),
            strpos($contenu, 'Livre intermédiaire en retard')
        );
    }

    public function testDeletionByGetIsImpossible(): void
    {
        $adherent = $this->createAdherent();
        $this->authenticateAdmin();
        $this->client->request('GET', '/admin/adherents/'.$adherent->getId().'/supprimer');

        self::assertResponseStatusCodeSame(405);
    }

    public function testMemberWithoutHistoryCanBeDeletedWithValidCsrfToken(): void
    {
        $adherent = $this->createAdherent();
        $id = $adherent->getId();
        $this->authenticateAdmin();
        $crawler = $this->client->request('GET', '/admin/adherents/'.$id);
        $form = $crawler->selectButton('Supprimer')->form();

        $this->client->submit($form);

        self::assertResponseRedirects('/admin/adherents');
        self::assertNull($this->adherentRepository->find($id));
    }

    public function testMemberWithHistoryCannotBeDeleted(): void
    {
        $adherent = $this->createAdherent();
        $id = $adherent->getId();
        $this->authenticateAdmin();
        $crawler = $this->client->request('GET', '/admin/adherents/'.$id);
        $token = $crawler->selectButton('Supprimer')->form()->get('_token')->getValue();
        $this->createLoan($adherent, 'Livre avec historique', new \DateTimeImmutable('-1 day'));

        $this->client->request('POST', '/admin/adherents/'.$id.'/supprimer', [
            '_token' => $token,
        ]);

        self::assertResponseRedirects('/admin/adherents');
        self::assertNotNull($this->adherentRepository->find($id));
        $this->client->followRedirect();
        self::assertSelectorTextContains('body', 'historique d’emprunt');
    }

    public function testInvalidCsrfTokenDoesNotDeleteMember(): void
    {
        $adherent = $this->createAdherent();
        $id = $adherent->getId();
        $this->authenticateAdmin();

        $this->client->request('POST', '/admin/adherents/'.$id.'/supprimer', [
            '_token' => 'jeton-invalide',
        ]);

        self::assertResponseRedirects('/admin/adherents');
        self::assertNotNull($this->adherentRepository->find($id));
    }

    private function authenticateAdmin(): void
    {
        $this->client->loginUser($this->admin);
    }

    private function createAdherent(string $nom = 'Adhérent de test'): Adherent
    {
        $adherent = (new Adherent())
            ->setNom($nom)
            ->setPrenom('Prénom test')
            ->setEmail($this->uniqueEmail())
            ->setNumeroAdherent($this->uniqueNumero());
        $this->entityManager->persist($adherent);
        $this->entityManager->flush();

        return $adherent;
    }

    private function createLoan(
        Adherent $adherent,
        string $titre,
        \DateTimeImmutable $dateEmprunt,
        ?\DateTimeImmutable $dateRetourEffective = null,
        ?\DateTimeImmutable $dateRetourPrevue = null,
    ): void {
        $livre = (new Livre())
            ->setTitre($titre)
            ->setAuteur('Auteur test')
            ->setIsbn($this->uniqueIsbn())
            ->setAnneePublication(2020)
            ->setCategorie('Roman');
        $emprunt = (new Emprunt())
            ->setLivre($livre)
            ->setAdherent($adherent)
            ->setDateEmprunt($dateEmprunt)
            ->setDateRetourPrevue($dateRetourPrevue ?? new \DateTimeImmutable('+14 days'))
            ->setDateRetourEffective($dateRetourEffective);
        $adherent->addEmprunt($emprunt);
        $this->entityManager->persist($livre);
        $this->entityManager->persist($emprunt);
        $this->entityManager->flush();
    }

    private function uniqueEmail(): string
    {
        return 'adherent-'.bin2hex(random_bytes(6)).'@bibliogest.fr';
    }

    private function uniqueNumero(): string
    {
        return 'ADH-'.bin2hex(random_bytes(5));
    }

    private function uniqueIsbn(): string
    {
        return '979'.str_pad((string) random_int(0, 9999999999), 10, '0', STR_PAD_LEFT);
    }
}
