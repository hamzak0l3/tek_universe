<?php

namespace App\Repository;

use App\Entity\Produit;
use App\Entity\Categorie;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\ORM\Tools\Pagination\Paginator;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Produit>
 */
class ProduitRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Produit::class);
    }

    /**
     * @return Produit[]
     */
    public function findPromoProducts(int $limit = 8): array
    {
        return $this->createQueryBuilder('p')
            ->andWhere('p.isPromo = :val')
            ->setParameter('val', true)
            ->setMaxResults($limit)
            ->getQuery()
            ->getResult();
    }

    /**
     * @return Produit[]
     */
    public function findNewProducts(int $page = 1, int $limit = 12): Paginator
    {
        $qb = $this->createQueryBuilder('p')
            ->orderBy('p.dateCreation', 'DESC')
            ->setFirstResult(($page - 1) * $limit)
            ->setMaxResults($limit);

        return new Paginator($qb->getQuery());
    }

    /**
     * Best products sold since the current week's Monday
     * @return Produit[]
     */
    public function findBestOfWeek(int $limit = 8): array
    {
        $monday = new \DateTime('monday this week');
        $monday->setTime(0, 0, 0);

        return $this->createQueryBuilder('p')
            ->andWhere('p.dateCreation >= :date')
            ->setParameter('date', $monday)
            ->orderBy('p.salesCount', 'DESC')
            ->setMaxResults($limit)
            ->getQuery()
            ->getResult();
    }

    /**
     * Best products sold since the 1st of the current month
     * @return Produit[]
     */
    public function findBestOfMonth(int $limit = 8): array
    {
        $firstDay = new \DateTime('first day of this month');
        $firstDay->setTime(0, 0, 0);

        return $this->createQueryBuilder('p')
            ->andWhere('p.dateCreation >= :date')
            ->setParameter('date', $firstDay)
            ->orderBy('p.salesCount', 'DESC')
            ->setMaxResults($limit)
            ->getQuery()
            ->getResult();
    }

    /**
     * Best products sold since Jan 1st of current year
     * @return Produit[]
     */
    public function findBestOfYear(int $limit = 8): array
    {
        $firstDayOfYear = new \DateTime('first day of January this year');
        $firstDayOfYear->setTime(0, 0, 0);

        return $this->createQueryBuilder('p')
            ->andWhere('p.dateCreation >= :date')
            ->setParameter('date', $firstDayOfYear)
            ->orderBy('p.salesCount', 'DESC')
            ->setMaxResults($limit)
            ->getQuery()
            ->getResult();
    }

    /**
     * @param array $filters ['minPrice' => float, 'maxPrice' => float, 'promoOnly' => bool, 'sort' => string]
     */
    public function findByCategory(Categorie $category, array $filters = [], int $page = 1, int $limit = 12): Paginator
    {
        $qb = $this->createQueryBuilder('p')
            ->andWhere('p.categorie = :category')
            ->setParameter('category', $category);

        $this->applyFilters($qb, $filters);

        $qb->setFirstResult(($page - 1) * $limit)
           ->setMaxResults($limit);

        return new Paginator($qb->getQuery());
    }

    public function searchProducts(string $keyword, ?Categorie $category = null, int $page = 1, int $limit = 12): Paginator
    {
        $qb = $this->createQueryBuilder('p')
            ->andWhere('p.nom LIKE :keyword OR p.description LIKE :keyword OR p.reference LIKE :keyword')
            ->setParameter('keyword', '%' . $keyword . '%');

        if ($category) {
            $qb->andWhere('p.categorie = :category')
               ->setParameter('category', $category);
        }

        $qb->setFirstResult(($page - 1) * $limit)
           ->setMaxResults($limit);

        return new Paginator($qb->getQuery());
    }

    /**
     * @return Produit[]
     */
    public function findSimilarProducts(Produit $product, int $limit = 4): array
    {
        return $this->createQueryBuilder('p')
            ->andWhere('p.categorie = :category')
            ->andWhere('p.id != :id')
            ->setParameter('category', $product->getCategorie())
            ->setParameter('id', $product->getId())
            ->setMaxResults($limit)
            ->getQuery()
            ->getResult();
    }

    private function applyFilters($qb, array $filters): void
    {
        if (isset($filters['minPrice']) && !empty($filters['minPrice'])) {
            $qb->andWhere('p.prixHT >= :minPrice')
               ->setParameter('minPrice', $filters['minPrice']);
        }

        if (isset($filters['maxPrice']) && !empty($filters['maxPrice'])) {
            $qb->andWhere('p.prixHT <= :maxPrice')
               ->setParameter('maxPrice', $filters['maxPrice']);
        }

        if (isset($filters['promoOnly']) && $filters['promoOnly']) {
            $qb->andWhere('p.isPromo = :promo')
               ->setParameter('promo', true);
        }

        $sort = $filters['sort'] ?? 'newest';
        switch ($sort) {
            case 'price_asc':
                $qb->orderBy('p.prixHT', 'ASC');
                break;
            case 'price_desc':
                $qb->orderBy('p.prixHT', 'DESC');
                break;
            case 'sales':
                $qb->orderBy('p.salesCount', 'DESC');
                break;
            case 'newest':
            default:
                $qb->orderBy('p.dateCreation', 'DESC');
                break;
        }
    }
}
