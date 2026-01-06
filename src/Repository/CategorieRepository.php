<?php

namespace App\Repository;

use App\Entity\Categorie;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Categorie>
 */
class CategorieRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Categorie::class);
    }

    /**
     * @return array Array of arrays with 'category' (Categorie) and 'productCount' (int)
     */
    public function findAllWithProductCount(): array
    {
        return $this->createQueryBuilder('c')
            ->select('c as category', 'COUNT(p.id) as productCount')
            ->leftJoin('c.produits', 'p')
            ->groupBy('c.id')
            ->getQuery()
            ->getResult();
    }
}
