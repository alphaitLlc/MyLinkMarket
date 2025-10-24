<?php

namespace App\Repository;

use App\Entity\Promotion;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Promotion>
 */
class PromotionRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Promotion::class);
    }

    public function save(Promotion $entity, bool $flush = false): void
    {
        $this->getEntityManager()->persist($entity);

        if ($flush) {
            $this->getEntityManager()->flush();
        }
    }

    public function remove(Promotion $entity, bool $flush = false): void
    {
        $this->getEntityManager()->remove($entity);

        if ($flush) {
            $this->getEntityManager()->flush();
        }
    }

    public function findActivePromotions(): array
    {
        $now = new \DateTimeImmutable();
        
        return $this->createQueryBuilder('p')
            ->andWhere('p.isActive = :isActive')
            ->andWhere('p.startsAt <= :now')
            ->andWhere('(p.endsAt IS NULL OR p.endsAt > :now)')
            ->andWhere('p.maxUses IS NULL OR p.usedCount < p.maxUses')
            ->setParameter('isActive', true)
            ->setParameter('now', $now)
            ->orderBy('p.priority', 'DESC')
            ->addOrderBy('p.createdAt', 'DESC')
            ->getQuery()
            ->getResult();
    }

    public function findApplicablePromotions(iterable $productIds = [], iterable $categoryIds = []): array
    {
        $now = new \DateTimeImmutable();
        $queryBuilder = $this->createQueryBuilder('p')
            ->leftJoin('p.products', 'prod')
            ->leftJoin('p.categories', 'cat')
            ->andWhere('p.isActive = :isActive')
            ->andWhere('p.startsAt <= :now')
            ->andWhere('(p.endsAt IS NULL OR p.endsAt > :now)')
            ->andWhere('p.maxUses IS NULL OR p.usedCount < p.maxUses')
            ->setParameter('isActive', true)
            ->setParameter('now', $now);

        $orConditions = [];
        $parameters = [];
        
        // Promotions sans restrictions de produits/catégories
        $orConditions[] = 'SIZE(p.products) = 0 AND SIZE(p.categories) = 0';
        
        // Promotions par produits spécifiques
        if (!empty($productIds)) {
            $orConditions[] = 'prod.id IN (:productIds)';
            $parameters['productIds'] = $productIds;
        }
        
        // Promotions par catégories
        if (!empty($categoryIds)) {
            $orConditions[] = 'cat.id IN (:categoryIds)';
            $parameters['categoryIds'] = $categoryIds;
        }
        
        // Ajout des conditions OR
        $queryBuilder->andWhere(implode(' OR ', $orConditions));
        
        // Ajout des paramètres
        foreach ($parameters as $key => $value) {
            $queryBuilder->setParameter($key, $value);
        }
        
        return $queryBuilder
            ->orderBy('p.priority', 'DESC')
            ->addOrderBy('p.createdAt', 'DESC')
            ->getQuery()
            ->getResult();
    }

    public function findExpiredPromotions(): array
    {
        $now = new \DateTimeImmutable();
        
        return $this->createQueryBuilder('p')
            ->andWhere('p.endsAt < :now')
            ->andWhere('p.isActive = :isActive')
            ->setParameter('now', $now)
            ->setParameter('isActive', true)
            ->getQuery()
            ->getResult();
    }

    public function findUpcomingPromotions(): array
    {
        $now = new \DateTimeImmutable();
        
        return $this->createQueryBuilder('p')
            ->andWhere('p.startsAt > :now')
            ->andWhere('p.isActive = :isActive')
            ->setParameter('now', $now)
            ->setParameter('isActive', true)
            ->orderBy('p.startsAt', 'ASC')
            ->getQuery()
            ->getResult();
    }

    public function incrementUsedCount(Promotion $promotion, bool $flush = true): void
    {
        $promotion->setUsedCount($promotion->getUsedCount() + 1);
        
        if ($flush) {
            $this->getEntityManager()->flush();
        }
    }

    public function getPromotionStats(): array
    {
        $now = new \DateTimeImmutable();
        
        // Nombre total de promotions
        $total = (int) $this->createQueryBuilder('p')
            ->select('COUNT(p.id)')
            ->getQuery()
            ->getSingleScalarResult();
        
        // Promotions actives
        $active = (int) $this->createQueryBuilder('p')
            ->select('COUNT(p.id)')
            ->andWhere('p.isActive = :isActive')
            ->andWhere('p.startsAt <= :now')
            ->andWhere('(p.endsAt IS NULL OR p.endsAt > :now)')
            ->setParameter('isActive', true)
            ->setParameter('now', $now)
            ->getQuery()
            ->getSingleScalarResult();
        
        // Promotions à venir
        $upcoming = (int) $this->createQueryBuilder('p')
            ->select('COUNT(p.id)')
            ->andWhere('p.isActive = :isActive')
            ->andWhere('p.startsAt > :now')
            ->setParameter('isActive', true)
            ->setParameter('now', $now)
            ->getQuery()
            ->getSingleScalarResult();
        
        // Promotions expirées
        $expired = (int) $this->createQueryBuilder('p')
            ->select('COUNT(p.id)')
            ->andWhere('p.endsAt < :now')
            ->setParameter('now', $now)
            ->getQuery()
            ->getSingleScalarResult();
        
        return [
            'total' => $total,
            'active' => $active,
            'upcoming' => $upcoming,
            'expired' => $expired,
        ];
    }
}
