<?php

namespace App\Repository;

use App\Entity\Order;
use App\Entity\User;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Order>
 */
class OrderRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Order::class);
    }

    public function save(Order $entity, bool $flush = false): void
    {
        $this->getEntityManager()->persist($entity);

        if ($flush) {
            $this->getEntityManager()->flush();
        }
    }

    public function remove(Order $entity, bool $flush = false): void
    {
        $this->getEntityManager()->remove($entity);

        if ($flush) {
            $this->getEntityManager()->flush();
        }
    }

    public function findUserOrders(
        User $user,
        ?string $status = null,
        ?\DateTimeInterface $startDate = null,
        ?\DateTimeInterface $endDate = null,
        int $limit = 10,
        int $offset = 0
    ): array {
        $queryBuilder = $this->createQueryBuilder('o')
            ->leftJoin('o.items', 'i')
            ->addSelect('i')
            ->leftJoin('i.productVariant', 'v')
            ->addSelect('v')
            ->leftJoin('v.product', 'p')
            ->addSelect('p')
            ->where('o.user = :user')
            ->setParameter('user', $user)
            ->orderBy('o.createdAt', 'DESC')
            ->setFirstResult($offset)
            ->setMaxResults($limit);

        if ($status) {
            $queryBuilder->andWhere('o.status = :status')
                ->setParameter('status', $status);
        }

        if ($startDate) {
            $queryBuilder->andWhere('o.createdAt >= :startDate')
                ->setParameter('startDate', $startDate);
        }

        if ($endDate) {
            $queryBuilder->andWhere('o.createdAt <= :endDate')
                ->setParameter('endDate', $endDate);
        }

        return $queryBuilder->getQuery()->getResult();
    }

    public function findRecentOrders(int $limit = 10): array
    {
        return $this->createQueryBuilder('o')
            ->orderBy('o.createdAt', 'DESC')
            ->setMaxResults($limit)
            ->getQuery()
            ->getResult();
    }

    public function getOrderStats(\DateTimeInterface $startDate = null, \DateTimeInterface $endDate = null): array
    {
        $queryBuilder = $this->createQueryBuilder('o')
            ->select([
                'COUNT(o.id) as total_orders',
                'SUM(o.totalAmount) as total_revenue',
                'AVG(o.totalAmount) as average_order_value',
                'o.currency',
                'o.status',
                'COUNT(DISTINCT o.user) as unique_customers'
            ])
            ->groupBy('o.currency, o.status');

        if ($startDate) {
            $queryBuilder->andWhere('o.createdAt >= :startDate')
                ->setParameter('startDate', $startDate);
        }

        if ($endDate) {
            $queryBuilder->andWhere('o.createdAt <= :endDate')
                ->setParameter('endDate', $endDate);
        }

        return $queryBuilder->getQuery()->getResult();
    }

    public function getSalesByPeriod(
        \DateTimeInterface $startDate,
        \DateTimeInterface $endDate,
        string $period = 'day',
        string $status = 'completed'
    ): array {
        $dateFormat = match ($period) {
            'month' => 'DATE_FORMAT(o.createdAt, \'%Y-%m-01\')',
            'year' => 'DATE_FORMAT(o.createdAt, \'%Y-01-01\')',
            default => 'DATE(o.createdAt)',
        };

        return $this->createQueryBuilder('o')
            ->select([
                "$dateFormat as period",
                'SUM(o.totalAmount) as total_sales',
                'COUNT(o.id) as order_count',
                'o.currency'
            ])
            ->where('o.status = :status')
            ->andWhere('o.createdAt BETWEEN :startDate AND :endDate')
            ->groupBy('period, o.currency')
            ->orderBy('period', 'ASC')
            ->setParameter('status', $status)
            ->setParameter('startDate', $startDate)
            ->setParameter('endDate', $endDate)
            ->getQuery()
            ->getResult();
    }

    public function findOrdersNeedingFollowUp(): array
    {
        $date = new \DateTimeImmutable('-3 days');
        
        return $this->createQueryBuilder('o')
            ->where('o.status IN (:statuses)')
            ->andWhere('o.updatedAt < :date')
            ->setParameter('statuses', ['processing', 'shipped'])
            ->setParameter('date', $date)
            ->getQuery()
            ->getResult();
    }
}
