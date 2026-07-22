<?php

namespace App\Service;

use App\Entity\Adherent;
use App\Entity\Emprunt;
use App\Entity\Livre;
use Doctrine\ORM\EntityManagerInterface;
use DomainException;

class EmpruntManager
{
    public function __construct(private readonly EntityManagerInterface $entityManager)
    {
    }

    public function emprunter(Livre $livre, Adherent $adherent): Emprunt
    {
        if (!$livre->isDisponible()) {
            throw new DomainException('Ce livre n\'est pas disponible pour un emprunt.');
        }

        $dateReference = new \DateTimeImmutable('now');

        $emprunt = new Emprunt();
        $emprunt->setDateEmprunt($dateReference);
        $emprunt->setDateRetourPrevue($dateReference->modify('+14 days'));

        $livre->addEmprunt($emprunt);
        $adherent->addEmprunt($emprunt);

        $livre->setDisponible(false);

        $this->entityManager->persist($emprunt);
        $this->entityManager->flush();

        return $emprunt;
    }

    public function retourner(Emprunt $emprunt): void
    {
        if ($emprunt->getDateRetourEffective() !== null) {
            throw new DomainException('Cet emprunt a déjà été retourné.');
        }

        $livre = $emprunt->getLivre();
        if ($livre === null) {
            throw new \LogicException(
                'Cet emprunt n’est associé à aucun livre.'
            );
        }

        $dateRetour = new \DateTimeImmutable('now');
        $emprunt->setDateRetourEffective($dateRetour);
        $livre->setDisponible(true);

        $this->entityManager->flush();
    }
}
