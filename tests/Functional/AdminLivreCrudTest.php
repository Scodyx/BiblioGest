<?php

namespace App\Tests\Functional;

use App\Entity\Adherent;
use App\Entity\Emprunt;
use App\Entity\Livre;
use App\Entity\User;
use App\Repository\LivreRepository;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Tools\SchemaTool;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

class AdminLivreCrudTest extends WebTestCase
{
    private KernelBrowser $client;
    private EntityManagerInterface $entityManager;
    private LivreRepository $livreRepository;
    private User $admin;

    protected function setUp(): void
    {
        $this->client = static::createClient();
        $this->client->disableReboot();
        $container = static::getContainer();
        $this->entityManager = $container->get(EntityManagerInterface::class);
        $this->livreRepository = $container->get(LivreRepository::class);

        $schemaManager = $this->entityManager->getConnection()->createSchemaManager();
        if (!$schemaManager->tablesExist(['user', 'livre', 'adherent', 'emprunt'])) {
            (new SchemaTool($this->entityManager))->createSchema(
                $this->entityManager->getMetadataFactory()->getAllMetadata()
            );
        }

        $this->entityManager->getConnection()->beginTransaction();

        $this->admin = (new User())
            ->setEmail('admin-livre-'.bin2hex(random_bytes(6)).'@bibliogest.fr')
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
        $this->client->request('GET', '/admin/livres');

        self::assertResponseRedirects('/login');
    }

    public function testAdministratorCanAccessBookList(): void
    {
        $this->authenticateAdmin();
        $this->client->request('GET', '/admin/livres');

        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('main h1', 'Gestion des livres');
    }

    public function testAdministratorCreatesAvailableBookWithoutAvailabilityField(): void
    {
        $this->authenticateAdmin();
        $crawler = $this->client->request('GET', '/admin/livres/nouveau');

        self::assertResponseIsSuccessful();
        self::assertSelectorNotExists('input[name="livre[disponible]"]');
        self::assertSelectorNotExists('select[name="livre[disponible]"]');

        $isbn = $this->uniqueIsbn();
        $form = $crawler->selectButton('Enregistrer')->form([
            'livre[titre]' => 'Livre créé par le test',
            'livre[auteur]' => 'Auteur Test',
            'livre[isbn]' => $isbn,
            'livre[anneePublication]' => '2024',
            'livre[categorie]' => 'Roman',
        ]);
        $this->client->submit($form);

        self::assertResponseRedirects('/admin/livres');
        $livre = $this->livreRepository->findOneBy(['isbn' => $isbn]);
        self::assertNotNull($livre);
        self::assertTrue($livre->isDisponible());
    }

    public function testAdministratorEditsBook(): void
    {
        $livre = $this->createLivre('Titre initial');
        $this->authenticateAdmin();
        $crawler = $this->client->request('GET', '/admin/livres/'.$livre->getId().'/modifier');
        $form = $crawler->selectButton('Modifier')->form([
            'livre[titre]' => 'Titre modifié',
        ]);

        $this->client->submit($form);

        self::assertResponseRedirects('/admin/livres');
        $livreModifie = static::getContainer()->get(LivreRepository::class)->find($livre->getId());
        self::assertNotNull($livreModifie);
        self::assertSame('Titre modifié', $livreModifie->getTitre());
    }

    public function testDeletionByGetIsImpossible(): void
    {
        $livre = $this->createLivre();
        $this->authenticateAdmin();
        $this->client->request('GET', '/admin/livres/'.$livre->getId().'/supprimer');

        self::assertResponseStatusCodeSame(405);
    }

    public function testBookWithoutLoanCanBeDeletedWithValidCsrfToken(): void
    {
        $livre = $this->createLivre();
        $id = $livre->getId();
        $this->authenticateAdmin();
        $crawler = $this->client->request('GET', '/admin/livres/'.$id);
        $form = $crawler->selectButton('Supprimer')->form();

        $this->client->submit($form);

        self::assertResponseRedirects('/admin/livres');
        self::assertNull($this->livreRepository->find($id));
    }

    public function testBookWithLoanHistoryCannotBeDeleted(): void
    {
        $livre = $this->createLivre();
        $id = $livre->getId();
        $this->authenticateAdmin();
        $crawler = $this->client->request('GET', '/admin/livres/'.$id);
        $form = $crawler->selectButton('Supprimer')->form();
        $token = $form->get('_token')->getValue();
        $this->createLoanFor($livre);

        $this->client->request('POST', '/admin/livres/'.$id.'/supprimer', [
            '_token' => $token,
        ]);

        self::assertResponseRedirects('/admin/livres');
        self::assertNotNull($this->livreRepository->find($id));
        $this->client->followRedirect();
        self::assertSelectorTextContains('body', 'historique d’emprunt');
    }

    public function testInvalidCsrfTokenDoesNotDeleteBook(): void
    {
        $livre = $this->createLivre();
        $id = $livre->getId();
        $this->authenticateAdmin();

        $this->client->request('POST', '/admin/livres/'.$id.'/supprimer', [
            '_token' => 'jeton-invalide',
        ]);

        self::assertResponseRedirects('/admin/livres');
        self::assertNotNull($this->livreRepository->find($id));
    }

    private function authenticateAdmin(): void
    {
        $this->client->loginUser($this->admin);
    }

    private function createLivre(string $titre = 'Livre de test'): Livre
    {
        $livre = (new Livre())
            ->setTitre($titre)
            ->setAuteur('Auteur de test')
            ->setIsbn($this->uniqueIsbn())
            ->setAnneePublication(2020)
            ->setCategorie('Roman');
        $this->entityManager->persist($livre);
        $this->entityManager->flush();

        return $livre;
    }

    private function createLoanFor(Livre $livre): void
    {
        $adherent = (new Adherent())
            ->setNom('Test')
            ->setPrenom('Adhérent')
            ->setEmail('adherent-'.bin2hex(random_bytes(6)).'@bibliogest.fr')
            ->setNumeroAdherent('TEST-'.bin2hex(random_bytes(4)));
        $emprunt = (new Emprunt())
            ->setLivre($livre)
            ->setAdherent($adherent)
            ->setDateRetourPrevue(new \DateTimeImmutable('+14 days'));
        $livre->addEmprunt($emprunt);
        $this->entityManager->persist($adherent);
        $this->entityManager->persist($emprunt);
        $this->entityManager->flush();
    }

    private function uniqueIsbn(): string
    {
        return '978'.str_pad((string) random_int(0, 9999999999), 10, '0', STR_PAD_LEFT);
    }
}
