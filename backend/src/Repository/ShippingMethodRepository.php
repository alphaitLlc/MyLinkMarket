<?php

namespace App\Repository;

use App\Entity\ShippingMethod;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<ShippingMethod>
 */
class ShippingMethodRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, ShippingMethod::class);
    }

    public function save(ShippingMethod $entity, bool $flush = false): void
    {
        $this->getEntityManager()->persist($entity);

        if ($flush) {
            $this->getEntityManager()->flush();
        }
    }

    public function remove(ShippingMethod $entity, bool $flush = false): void
    {
        $this->getEntityManager()->remove($entity);

        if ($flush) {
            $this->getEntityManager()->flush();
        }
    }

    public function findActiveMethods(?string $countryCode = null): array
    {
        $queryBuilder = $this->createQueryBuilder('sm')
            ->andWhere('sm.isActive = :isActive')
            ->setParameter('isActive', true)
            ->orderBy('sm.position', 'ASC');

        if ($countryCode) {
            $queryBuilder->andWhere('sm.countries IS EMPTY OR :countryCode MEMBER OF sm.countries')
                ->setParameter('countryCode', $countryCode);
        }

        return $queryBuilder->getQuery()->getResult();
    }

    public function findDefaultMethod(): ?ShippingMethod
    {
        return $this->createQueryBuilder('sm')
            ->andWhere('sm.isDefault = :isDefault')
            ->andWhere('sm.isActive = :isActive')
            ->setParameter('isDefault', true)
            ->setParameter('isActive', true)
            ->setMaxResults(1)
            ->getQuery()
            ->getOneOrNullResult();
    }

    public function getAvailableMethodsForCart(
        string $countryCode,
        float $cartTotal,
        float $cartWeight,
        array $productDimensions
    ): array {
        $queryBuilder = $this->createQueryBuilder('sm')
            ->andWhere('sm.isActive = :isActive')
            ->andWhere('sm.countries IS EMPTY OR :countryCode MEMBER OF sm.countries')
            ->setParameter('isActive', true)
            ->setParameter('countryCode', $countryCode)
            ->orderBy('sm.position', 'ASC');

        // Filtrer par montant minimum de commande si défini
        $queryBuilder->andWhere('sm.minOrderAmount IS NULL OR sm.minOrderAmount <= :cartTotal')
            ->setParameter('cartTotal', $cartTotal);

        // Filtrer par poids maximum si défini
        if ($cartWeight > 0) {
            $queryBuilder->andWhere('sm.maxWeight IS NULL OR sm.maxWeight >= :cartWeight')
                ->setParameter('cartWeight', $cartWeight);
        }

        // Filtrer par dimensions si définies
        if (!empty($productDimensions)) {
            if (isset($productDimensions['length'])) {
                $queryBuilder->andWhere('sm.maxLength IS NULL OR sm.maxLength >= :length')
                    ->setParameter('length', $productDimensions['length']);
            }
            if (isset($productDimensions['width'])) {
                $queryBuilder->andWhere('sm.maxWidth IS NULL OR sm.maxWidth >= :width')
                    ->setParameter('width', $productDimensions['width']);
            }
            if (isset($productDimensions['height'])) {
                $queryBuilder->andWhere('sm.maxHeight IS NULL OR sm.maxHeight >= :height')
                    ->setParameter('height', $productDimensions['height']);
            }
        }

        return $queryBuilder->getQuery()->getResult();
    }

    public function updatePositions(array $positions): void
    {
        $entityManager = $this->getEntityManager();
        
        foreach ($positions as $position => $id) {
            $entityManager->createQuery(
                'UPDATE ' . ShippingMethod::class . ' sm 
                 SET sm.position = :position 
                 WHERE sm.id = :id'
            )
            ->setParameter('position', $position)
            ->setParameter('id', $id)
            ->execute();
        }
    }

    public function getShippingMethodStats(): array
    {
        $stats = [];
        
        // Nombre total de méthodes d'expédition
        $stats['total'] = (int) $this->createQueryBuilder('sm')
            ->select('COUNT(sm.id)')
            ->getQuery()
            ->getSingleScalarResult();
        
        // Méthodes actives
        $stats['active'] = (int) $this->createQueryBuilder('sm')
            ->select('COUNT(sm.id)')
            ->where('sm.isActive = :isActive')
            ->setParameter('isActive', true)
            ->getQuery()
            ->getSingleScalarResult();
        
        // Méthodes par pays (top 5)
        $stats['by_country'] = $this->createQueryBuilder('sm')
            ->select('COUNT(sm.id) as method_count, c as country')
            ->leftJoin('sm.countries', 'c')
            ->groupBy('c')
            ->orderBy('method_count', 'DESC')
            ->setMaxResults(5)
            ->getQuery()
            ->getResult();
        
        return $stats;
    }
}
