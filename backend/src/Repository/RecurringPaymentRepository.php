<?php

namespace App\Repository;

use App\Entity\RecurringPayment;
use App\Entity\User;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<RecurringPayment>
 */
class RecurringPaymentRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, RecurringPayment::class);
    }

    public function save(RecurringPayment $entity, bool $flush = false): void
    {
        $this->getEntityManager()->persist($entity);

        if ($flush) {
            $this->getEntityManager()->flush();
        }
    }

    public function remove(RecurringPayment $entity, bool $flush = false): void
    {
        $this->getEntityManager()->remove($entity);

        if ($flush) {
            $this->getEntityManager()->flush();
        }
    }

    public function findActivePayments(): array
    {
        return $this->createQueryBuilder('rp')
            ->andWhere('rp.status = :status')
            ->andWhere('rp.nextPaymentDate <= :nextPaymentDate')
            ->setParameter('status', 'active')
            ->setParameter('nextPaymentDate', new \DateTimeImmutable('+1 day'))
            ->getQuery()
            ->getResult();
    }

    public function findUserRecurringPayments(User $user, array $filters = []): array
    {
        $queryBuilder = $this->createQueryBuilder('rp')
            ->andWhere('rp.user = :user')
            ->setParameter('user', $user)
            ->orderBy('rp.nextPaymentDate', 'DESC');

        if (!empty($filters['status'])) {
            $queryBuilder->andWhere('rp.status = :status')
                ->setParameter('status', $filters['status']);
        }

        return $queryBuilder->getQuery()->getResult();
    }

    public function cancelRecurringPayment(RecurringPayment $payment, bool $immediate = false): void
    {
        $payment->setStatus('cancelled');
        $payment->setCancelledAt(new \DateTimeImmutable());
        
        if ($immediate) {
            $payment->setNextPaymentDate(null);
        }
        
        $this->getEntityManager()->flush();
    }

    public function getRecurringRevenueStats(\DateTimeInterface $startDate = null, \DateTimeInterface $endDate = null): array
    {
        $queryBuilder = $this->createQueryBuilder('rp')
            ->select(
                'COUNT(rp.id) as total_subscriptions',
                'SUM(rp.amount) as monthly_recurring_revenue',
                'rp.currency as currency',
                'rp.interval as billing_cycle'
            )
            ->andWhere('rp.status = :status')
            ->groupBy('rp.currency, rp.interval')
            ->setParameter('status', 'active');

        if ($startDate) {
            $queryBuilder->andWhere('rp.nextPaymentDate >= :startDate')
                ->setParameter('startDate', $startDate);
        }

        if ($endDate) {
            $queryBuilder->andWhere('rp.nextPaymentDate <= :endDate')
                ->setParameter('endDate', $endDate);
        }

        return $queryBuilder->getQuery()->getResult();
    }

    public function getChurnRate(\DateTimeInterface $startDate, \DateTimeInterface $endDate): array
    {
        // Récupérer le nombre d'abonnements actifs au début de la période
        $startCount = (int) $this->createQueryBuilder('rp')
            ->select('COUNT(rp.id)')
            ->where('rp.status = :status')
            ->andWhere('rp.createdAt <= :startDate')
            ->andWhere('(rp.cancelledAt IS NULL OR rp.cancelledAt > :startDate)')
            ->setParameter('status', 'active')
            ->setParameter('startDate', $startDate)
            ->getQuery()
            ->getSingleScalarResult();

        // Récupérer le nombre de résiliations pendant la période
        $cancelledCount = (int) $this->createQueryBuilder('rp')
            ->select('COUNT(rp.id)')
            ->where('rp.status = :status')
            ->andWhere('rp.cancelledAt BETWEEN :startDate AND :endDate')
            ->setParameter('status', 'cancelled')
            ->setParameter('startDate', $startDate)
            ->setParameter('endDate', $endDate)
            ->getQuery()
            ->getSingleScalarResult();

        // Calculer le taux de désabonnement
        $churnRate = $startCount > 0 ? ($cancelledCount / $startCount) * 100 : 0;

        return [
            'start_count' => $startCount,
            'cancelled_count' => $cancelledCount,
            'churn_rate' => round($churnRate, 2),
            'period' => [
                'start' => $startDate->format('Y-m-d'),
                'end' => $endDate->format('Y-m-d'),
            ],
        ];
    }

    public function findExpiringTrials(\DateTimeInterface $date): array
    {
        return $this->createQueryBuilder('rp')
            ->andWhere('rp.status = :status')
            ->andWhere('rp.trialEndsAt BETWEEN :now AND :endDate')
            ->setParameter('status', 'trial')
            ->setParameter('now', new \DateTimeImmutable())
            ->setParameter('endDate', $date)
            ->getQuery()
            ->getResult();
    }

    public function processFailedPayments(RecurringPayment $payment, array $paymentData): void
    {
        $payment->addPaymentToHistory([
            'status' => 'failed',
            'amount' => $payment->getAmount(),
            'currency' => $payment->getCurrency(),
            'error' => $paymentData['error'] ?? null,
            'attempt' => $paymentData['attempt'] ?? 1,
        ]);

        $this->getEntityManager()->flush();
    }
}
