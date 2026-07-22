<?php

namespace App\Repository;

use App\Entity\Adherent;
use App\Entity\Emprunt;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Emprunt>
 */
class EmpruntRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Emprunt::class);
    }

    public function countEnCours(): int
    {
        return $this->count(['dateRetourEffective' => null]);
    }

    public function countRetournes(): int
    {
        return (int) $this->createQueryBuilder('e')
            ->select('COUNT(e.id)')
            ->andWhere('e.dateRetourEffective IS NOT NULL')
            ->getQuery()
            ->getSingleScalarResult();
    }

    public function countEnRetard(?\DateTimeImmutable $maintenant = null): int
    {
        return (int) $this->createQueryBuilder('e')
            ->select('COUNT(e.id)')
            ->andWhere('e.dateRetourEffective IS NULL')
            ->andWhere('e.dateRetourPrevue < :maintenant')
            ->setParameter('maintenant', $maintenant ?? new \DateTimeImmutable())
            ->getQuery()
            ->getSingleScalarResult();
    }

    /**
     * @return list<Emprunt>
     */
    public function findHistoriqueByAdherent(Adherent $adherent): array
    {
        return $this->createQueryBuilder('e')
            ->addSelect('l')
            ->innerJoin('e.livre', 'l')
            ->andWhere('e.adherent = :adherent')
            ->setParameter('adherent', $adherent)
            ->orderBy('e.dateEmprunt', 'DESC')
            ->getQuery()
            ->getResult();
    }

    /**
     * @return list<Emprunt>
     */
    public function findAllWithRelations(): array
    {
        return $this->createQueryBuilder('e')
            ->addSelect('l', 'a')
            ->innerJoin('e.livre', 'l')
            ->innerJoin('e.adherent', 'a')
            ->orderBy('e.dateEmprunt', 'DESC')
            ->getQuery()
            ->getResult();
    }
}
