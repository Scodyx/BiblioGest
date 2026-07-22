<?php

namespace App\Tests\Unit;

use App\Entity\Adherent;
use App\Entity\Emprunt;
use App\Entity\Livre;
use App\Service\EmpruntManager;
use Doctrine\ORM\EntityManagerInterface;
use DomainException;
use PHPUnit\Framework\TestCase;

class EmpruntManagerTest extends TestCase
{
    public function testEmpruntReussiPourLivreDisponible(): void
    {
        $entityManager = $this->createMock(EntityManagerInterface::class);
        $entityManager->expects($this->once())->method('persist')->with($this->isInstanceOf(Emprunt::class));
        $entityManager->expects($this->once())->method('flush');

        $manager = new EmpruntManager($entityManager);
        $livre = new Livre();
        $livre->setTitre('Titre');
        $livre->setAuteur('Auteur');
        $livre->setIsbn('9781234567890');
        $livre->setAnneePublication(2024);
        $livre->setCategorie('Roman');
        $livre->setDisponible(true);

        $adherent = new Adherent();
        $adherent->setNom('Doe');
        $adherent->setPrenom('John');
        $adherent->setEmail('john@example.com');
        $adherent->setNumeroAdherent('A001');

        $emprunt = $manager->emprunter($livre, $adherent);

        $this->assertInstanceOf(Emprunt::class, $emprunt);
        $this->assertFalse($livre->isDisponible());
        $this->assertSame($livre, $emprunt->getLivre());
        $this->assertSame($adherent, $emprunt->getAdherent());
        $this->assertTrue($livre->getEmprunts()->contains($emprunt));
        $this->assertTrue($adherent->getEmprunts()->contains($emprunt));
    }

    public function testDateRetourPrevueCalculeeAPlusQuatorzeJours(): void
    {
        $entityManager = $this->createMock(EntityManagerInterface::class);
        $manager = new EmpruntManager($entityManager);

        $livre = new Livre();
        $livre->setTitre('Titre');
        $livre->setAuteur('Auteur');
        $livre->setIsbn('9781234567891');
        $livre->setAnneePublication(2024);
        $livre->setCategorie('Roman');
        $livre->setDisponible(true);

        $adherent = new Adherent();
        $adherent->setNom('Doe');
        $adherent->setPrenom('John');
        $adherent->setEmail('john2@example.com');
        $adherent->setNumeroAdherent('A002');

        $dateReference = new \DateTimeImmutable('now');
        $emprunt = $manager->emprunter($livre, $adherent);

        $this->assertEquals($dateReference->modify('+14 days')->format('Y-m-d H:i:s'), $emprunt->getDateRetourPrevue()->format('Y-m-d H:i:s'));
    }

    public function testEmpruntLivreIndisponibleDeclencheDomainException(): void
    {
        $this->expectException(DomainException::class);
        $this->expectExceptionMessage("Ce livre n'est pas disponible pour un emprunt.");

        $entityManager = $this->createMock(EntityManagerInterface::class);
        $entityManager->expects($this->never())->method('persist');
        $entityManager->expects($this->never())->method('flush');
        $manager = new EmpruntManager($entityManager);

        $livre = new Livre();
        $livre->setTitre('Titre');
        $livre->setAuteur('Auteur');
        $livre->setIsbn('9781234567892');
        $livre->setAnneePublication(2024);
        $livre->setCategorie('Roman');
        $livre->setDisponible(false);

        $adherent = new Adherent();
        $adherent->setNom('Doe');
        $adherent->setPrenom('John');
        $adherent->setEmail('john3@example.com');
        $adherent->setNumeroAdherent('A003');

        $manager->emprunter($livre, $adherent);
    }

    public function testRetourReussiMarqueLivreDisponible(): void
    {
        $entityManager = $this->createMock(EntityManagerInterface::class);
        $entityManager->expects($this->once())->method('flush');

        $manager = new EmpruntManager($entityManager);

        $livre = new Livre();
        $livre->setTitre('Titre');
        $livre->setAuteur('Auteur');
        $livre->setIsbn('9781234567893');
        $livre->setAnneePublication(2024);
        $livre->setCategorie('Roman');
        $livre->setDisponible(false);

        $adherent = new Adherent();
        $adherent->setNom('Doe');
        $adherent->setPrenom('John');
        $adherent->setEmail('john4@example.com');
        $adherent->setNumeroAdherent('A004');

        $emprunt = new Emprunt();
        $emprunt->setLivre($livre);
        $emprunt->setAdherent($adherent);
        $manager->retourner($emprunt);

        $this->assertTrue($livre->isDisponible());
        $this->assertNotNull($emprunt->getDateRetourEffective());
    }

    public function testRetourDeuxFoisDeclencheDomainException(): void
    {
        $this->expectException(DomainException::class);
        $this->expectExceptionMessage('Cet emprunt a déjà été retourné.');

        $entityManager = $this->createMock(EntityManagerInterface::class);
        $entityManager->expects($this->never())->method('flush');
        $manager = new EmpruntManager($entityManager);

        $emprunt = new Emprunt();
        $emprunt->setDateRetourEffective(new \DateTimeImmutable('now'));

        $manager->retourner($emprunt);
    }

    public function testRetourSansLivreAssocieDeclencheLogicException(): void
    {
        $this->expectException(\LogicException::class);
        $this->expectExceptionMessage('Cet emprunt n’est associé à aucun livre.');

        $entityManager = $this->createMock(EntityManagerInterface::class);
        $entityManager->expects($this->never())->method('flush');
        $manager = new EmpruntManager($entityManager);

        $emprunt = new Emprunt();

        $manager->retourner($emprunt);
    }
}
