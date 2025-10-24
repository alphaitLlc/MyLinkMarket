<?php

namespace App\Repository;

use App\Entity\Payment;
use App\Entity\User;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Payment>
 */
class PaymentRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Payment::class);
    }

    public function save(Payment $entity, bool $flush = false): void
    {
        $this->getEntityManager()->persist($entity);

        if ($flush) {
            $this->getEntityManager()->flush();
        }
    }

    public function remove(Payment $entity, bool $flush = false): void
    {
        $this->getEntityManager()->remove($entity);

        if ($flush) {
            $this->getEntityManager()->flush();
        }
    }

    public function findPaymentsByUser(User $user, array $filters = [], int $limit = 10, int $offset = 0): array
    {
        $queryBuilder = $this->createQueryBuilder('p')
            ->andWhere('p.user = :user')
            ->setParameter('user', $user)
            ->orderBy('p.createdAt', 'DESC')
            ->setMaxResults($limit)
            ->setFirstResult($offset);

        if (!empty($filters['status'])) {
            $queryBuilder->andWhere('p.status = :status')
                ->setParameter('status', $filters['status']);
        }

        if (!empty($filters['startDate'])) {
            $queryBuilder->andWhere('p.createdAt >= :startDate')
                ->setParameter('startDate', new \DateTimeImmutable($filters['startDate']));
        }

        if (!empty($filters['endDate'])) {
            $queryBuilder->andWhere('p.createdAt <= :endDate')
                ->setParameter('endDate', new \DateTimeImmutable($filters['endDate']));
        }

        return $queryBuilder->getQuery()->getResult();
    }

    public function findCompletedPaymentsByUser(User $user): array
    {
        return $this->createQueryBuilder('p')
            ->andWhere('p.user = :user')
            ->andWhere('p.status = :status')
            ->setParameter('user', $user)
            ->setParameter('status', 'completed')
            ->orderBy('p.createdAt', 'DESC')
            ->getQuery()
            ->getResult();
    }

    public function getTotalRevenue(\DateTimeInterface $startDate = null, \DateTimeInterface $endDate = null): float
    {
        $queryBuilder = $this->createQueryBuilder('p')
            ->select('SUM(p.amount) as total')
            ->andWhere('p.status = :status')
            ->setParameter('status', 'completed');

        if ($startDate) {
            $queryBuilder->andWhere('p.paidAt >= :startDate')
                ->setParameter('startDate', $startDate);
        }

        if ($endDate) {
            $queryBuilder->andWhere('p.paidAt <= :endDate')
                ->setParameter('endDate', $endDate);
        }

        $result = $queryBuilder->getQuery()->getSingleScalarResult();
        return $result ? (float)$result : 0.0;
    }

    public function getRevenueByPeriod(\DateTimeInterface $startDate, \DateTimeInterface $endDate, string $period = 'day'): array
    {
        $dateFormat = match ($period) {
            'month' => 'DATE_FORMAT(p.paidAt, \'%Y-%m-01\')',
            'year' => 'DATE_FORMAT(p.paidAt, \'%Y-01-01\')',
            default => 'DATE(p.paidAt)',
        };

        return $this->createQueryBuilder('p')
            ->select(
                "$dateFormat as period",
                'SUM(p.amount) as total',
                'COUNT(p.id) as count'
            )
            ->andWhere('p.status = :status')
            ->andWhere('p.paidAt BETWEEN :startDate AND :endDate')
            ->setParameter('status', 'completed')
            ->setParameter('startDate', $startDate)
            ->setParameter('endDate', $endDate)
            ->groupBy('period')
            ->orderBy('period', 'ASC')
            ->getQuery()
            ->getResult();
    }

    public function findPendingPaymentsOlderThan(\DateTimeInterface $date): array
    {
        return $this->createQueryBuilder('p')
            ->andWhere('p.status = :status')
            ->andWhere('p.createdAt < :date')
            ->setParameter('status', 'pending')
            ->setParameter('date', $date)
            ->getQuery()
            ->getResult();
    }

    public function getPaymentStats(\DateTimeInterface $startDate = null, \DateTimeInterface $endDate = null): array
    {
        $queryBuilder = $this->createQueryBuilder('p')
            ->select(
                'COUNT(p.id) as total_payments',
                'SUM(CASE WHEN p.status = \'completed\' THEN p.amount ELSE 0 END) as total_revenue',
                'AVG(CASE WHEN p.status = \'completed\' THEN p.amount ELSE NULL END) as average_order_value',
                'COUNT(DISTINCT p.user) as unique_customers',
                'p.currency as currency'
            )
            ->groupBy('p.currency');

        if ($startDate) {
            $queryBuilder->andWhere('p.createdAt >= :startDate')
                ->setParameter('startDate', $startDate);
        }

        if ($endDate) {
            $queryBuilder->andWhere('p.createdAt <= :endDate')
                ->setParameter('endDate', $endDate);
        }

        return $queryBuilder->getQuery()->getResult();
    }
}
