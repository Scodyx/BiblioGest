<?php

namespace App\Repository;

use App\Entity\Livre;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\ORM\QueryBuilder;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Livre>
 */
class LivreRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Livre::class);
    }

    /**
     * @return list<Livre>
     */
    public function rechercherDisponibles(?string $recherche = null, ?string $categorie = null): array
    {
        $recherche = $recherche !== null ? trim($recherche) : null;
        $categorie = $categorie !== null ? trim($categorie) : null;

        $queryBuilder = $this->createQueryBuilder('l')
            ->andWhere('l.disponible = :disponible')
            ->setParameter('disponible', true)
            ->orderBy('l.titre', 'ASC');

        if ($recherche !== null && $recherche !== '') {
            $queryBuilder
                ->andWhere(
                    $queryBuilder->expr()->orX(
                        'LOWER(l.titre) LIKE :recherche',
                        'LOWER(l.auteur) LIKE :recherche',
                    )
                )
                ->setParameter(
                    'recherche',
                    '%' . mb_strtolower($recherche, 'UTF-8') . '%'
                );
        }

        if ($categorie !== null && $categorie !== '') {
            $queryBuilder
                ->andWhere('l.categorie = :categorie')
                ->setParameter('categorie', $categorie);
        }

        return $queryBuilder->getQuery()->getResult();
    }

    /**
     * @return list<string>
     */
    public function findCategoriesDisponibles(): array
    {
        return $this->createQueryBuilder('l')
            ->select('DISTINCT l.categorie')
            ->andWhere('l.disponible = :disponible')
            ->setParameter('disponible', true)
            ->orderBy('l.categorie', 'ASC')
            ->getQuery()
            ->getSingleColumnResult();
    }

    public function findForPublicShow(int $id): ?Livre
    {
        return $this->find($id);
    }

    public function countDisponibles(): int
    {
        return $this->count(['disponible' => true]);
    }

    public function countIndisponibles(): int
    {
        return $this->count(['disponible' => false]);
    }

    public function createDisponiblesPourEmpruntQueryBuilder(): QueryBuilder
    {
        return $this->createQueryBuilder('l')
            ->andWhere('l.disponible = :disponible')
            ->setParameter('disponible', true)
            ->orderBy('l.titre', 'ASC');
    }
}
