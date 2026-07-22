<?php

namespace App\DataFixtures;

use App\Entity\Adherent;
use App\Entity\Livre;
use App\Entity\User;
use App\Service\EmpruntManager;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Persistence\ObjectManager;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

class AppFixtures extends Fixture
{
    public function __construct(
        private readonly UserPasswordHasherInterface $passwordHasher,
        private readonly EmpruntManager $empruntManager,
    ) {
    }

    public function load(ObjectManager $manager): void
    {
        $livres = [];
        $livresData = [
            ['titre' => 'Le Nom de la rose', 'auteur' => 'Umberto Eco', 'isbn' => '9782253000001', 'annee' => 1980, 'categorie' => 'Roman'],
            ['titre' => 'Dune', 'auteur' => 'Frank Herbert', 'isbn' => '9782253000002', 'annee' => 1965, 'categorie' => 'Science-fiction'],
            ['titre' => 'Le Hobbit', 'auteur' => 'J. R. R. Tolkien', 'isbn' => '9782253000003', 'annee' => 1937, 'categorie' => 'Fantastique'],
            ['titre' => 'Le Chien des Baskerville', 'auteur' => 'Arthur Conan Doyle', 'isbn' => '9782253000004', 'annee' => 1902, 'categorie' => 'Policier'],
            ['titre' => 'La Guerre des mondes', 'auteur' => 'H. G. Wells', 'isbn' => '9782253000005', 'annee' => 1897, 'categorie' => 'Science-fiction'],
            ['titre' => 'Sapiens', 'auteur' => 'Yuval Noah Harari', 'isbn' => '9782253000006', 'annee' => 2011, 'categorie' => 'Histoire'],
            ['titre' => 'Clean Code', 'auteur' => 'Robert C. Martin', 'isbn' => '9782253000007', 'annee' => 2008, 'categorie' => 'Informatique'],
            ['titre' => 'Au bonheur des ogres', 'auteur' => 'Daniel Pennac', 'isbn' => '9782253000008', 'annee' => 1985, 'categorie' => 'Roman'],
            ['titre' => 'Harry Potter à l’école des sorciers', 'auteur' => 'J. K. Rowling', 'isbn' => '9782253000009', 'annee' => 1997, 'categorie' => 'Fantastique'],
            ['titre' => 'Le Silence des agneaux', 'auteur' => 'Thomas Harris', 'isbn' => '9782253000010', 'annee' => 1988, 'categorie' => 'Policier'],
            ['titre' => 'Histoire mondiale de la France', 'auteur' => 'Patrick Boucheron', 'isbn' => '9782253000011', 'annee' => 2017, 'categorie' => 'Histoire'],
            ['titre' => 'Design Patterns', 'auteur' => 'Erich Gamma', 'isbn' => '9782253000012', 'annee' => 1994, 'categorie' => 'Informatique'],
        ];

        foreach ($livresData as $data) {
            $livre = new Livre();
            $livre->setTitre($data['titre']);
            $livre->setAuteur($data['auteur']);
            $livre->setIsbn($data['isbn']);
            $livre->setAnneePublication($data['annee']);
            $livre->setCategorie($data['categorie']);
            $livre->setDisponible(true);

            $manager->persist($livre);
            $livres[] = $livre;
        }

        $adherents = [];
        $adherentsData = [
            ['nom' => 'Martin', 'prenom' => 'Claire', 'email' => 'claire.martin@demo.local', 'numero' => 'ADH001'],
            ['nom' => 'Durand', 'prenom' => 'Lucas', 'email' => 'lucas.durand@demo.local', 'numero' => 'ADH002'],
            ['nom' => 'Petit', 'prenom' => 'Amélie', 'email' => 'amelie.petit@demo.local', 'numero' => 'ADH003'],
            ['nom' => 'Lemaire', 'prenom' => 'Sophie', 'email' => 'sophie.lemaire@demo.local', 'numero' => 'ADH004'],
            ['nom' => 'Garnier', 'prenom' => 'Nicolas', 'email' => 'nicolas.garnier@demo.local', 'numero' => 'ADH005'],
        ];

        foreach ($adherentsData as $data) {
            $adherent = new Adherent();
            $adherent->setNom($data['nom']);
            $adherent->setPrenom($data['prenom']);
            $adherent->setEmail($data['email']);
            $adherent->setNumeroAdherent($data['numero']);

            $manager->persist($adherent);
            $adherents[] = $adherent;
        }

        // Identifiants de démonstration exclusivement destinés à l’environnement de démonstration.
        $admin = new User();
        $admin->setEmail('admin@bibliogest.fr');
        $admin->setRoles(['ROLE_ADMIN']);
        $admin->setPassword($this->passwordHasher->hashPassword($admin, 'Admin123!'));

        $manager->persist($admin);

        $manager->flush();

        $this->empruntManager->emprunter($livres[0], $adherents[0]);
        $this->empruntManager->emprunter($livres[1], $adherents[1]);
    }
}
