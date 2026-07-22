<?php

namespace App\Tests\Functional;

use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Tools\SchemaTool;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

class AdminDashboardTest extends WebTestCase
{
    private KernelBrowser $client;
    private EntityManagerInterface $entityManager;
    private User $admin;

    protected function setUp(): void
    {
        $this->client = static::createClient();
        $container = static::getContainer();
        $this->entityManager = $container->get(EntityManagerInterface::class);

        $schemaManager = $this->entityManager->getConnection()->createSchemaManager();
        if (!$schemaManager->tablesExist(['user', 'livre', 'adherent', 'emprunt'])) {
            (new SchemaTool($this->entityManager))->createSchema(
                $this->entityManager->getMetadataFactory()->getAllMetadata()
            );
        }

        $this->entityManager->getConnection()->beginTransaction();

        $this->admin = (new User())
            ->setEmail('admin-test-'.bin2hex(random_bytes(6)).'@bibliogest.fr')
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

    public function testAnonymousVisitorIsRedirectedFromAdminToLogin(): void
    {
        $this->client->request('GET', '/admin');

        self::assertResponseRedirects('/login');
    }

    public function testLoginPageIsAvailable(): void
    {
        $this->client->request('GET', '/login');

        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('main h1', 'Connexion administrateur');
    }

    public function testAuthenticatedAdministratorCanAccessDashboard(): void
    {
        $this->client->loginUser($this->admin);
        $this->client->request('GET', '/admin');

        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('main h1', 'Tableau de bord administrateur');
        self::assertSelectorTextContains('body', $this->admin->getUserIdentifier());
    }

    public function testWrongPasswordDoesNotGrantAdminAccess(): void
    {
        $crawler = $this->client->request('GET', '/login');
        $form = $crawler->selectButton('Se connecter')->form([
            '_username' => $this->admin->getUserIdentifier(),
            '_password' => 'mauvais-mot-de-passe',
        ]);

        $this->client->submit($form);
        self::assertResponseRedirects('/login');
        $this->client->followRedirect();
        self::assertSelectorExists('.alert-danger');

        $this->client->request('GET', '/admin');
        self::assertResponseRedirects('/login');
    }
}
