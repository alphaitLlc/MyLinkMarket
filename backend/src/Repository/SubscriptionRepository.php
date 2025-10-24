<?php

namespace App\Repository;

use App\Entity\Subscription;
use App\Entity\User;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Subscription>
 */
class SubscriptionRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Subscription::class);
    }

    public function save(Subscription $entity, bool $flush = false): void
    {
        $this->getEntityManager()->persist($entity);

        if ($flush) {
            $this->getEntityManager()->flush();
        }
    }

    public function remove(Subscription $entity, bool $flush = false): void
    {
        $this->getEntityManager()->remove($entity);

        if ($flush) {
            $this->getEntityManager()->flush();
        }
    }

    public function findActiveSubscriptions(): array
    {
        return $this->createQueryBuilder('s')
            ->andWhere('s.status = :status')
            ->andWhere('(s.endsAt IS NULL OR s.endsAt > :now)')
            ->setParameter('status', 'active')
            ->setParameter('now', new \DateTimeImmutable())
            ->getQuery()
            ->getResult();
    }

    public function findExpiringSubscriptions(\DateTimeInterface $date): array
    {
        return $this->createQueryBuilder('s')
            ->andWhere('s.endsAt BETWEEN :now AND :date')
            ->andWhere('s.status = :status')
            ->setParameter('now', new \DateTimeImmutable())
            ->setParameter('date', $date)
            ->setParameter('status', 'active')
            ->getQuery()
            ->getResult();
    }

    public function findExpiredSubscriptions(): array
    {
        return $this->createQueryBuilder('s')
            ->andWhere('s.endsAt < :now')
            ->andWhere('s.status = :status')
            ->setParameter('now', new \DateTimeImmutable())
            ->setParameter('status', 'active')
            ->getQuery()
            ->getResult();
    }

    public function findUserActiveSubscription(User $user): ?Subscription
    {
        return $this->createQueryBuilder('s')
            ->andWhere('s.user = :user')
            ->andWhere('s.status = :status')
            ->andWhere('(s.endsAt IS NULL OR s.endsAt > :now)')
            ->setParameter('user', $user)
            ->setParameter('status', 'active')
            ->setParameter('now', new \DateTimeImmutable())
            ->setMaxResults(1)
            ->getQuery()
            ->getOneOrNullResult();
    }

    public function getUserSubscriptions(
        User $user,
        ?string $status = null,
        ?string $billingCycle = null,
        ?\DateTimeInterface $startDate = null,
        ?\DateTimeInterface $endDate = null,
        int $limit = 10,
        int $offset = 0
    ): array {
        $queryBuilder = $this->createQueryBuilder('s')
            ->andWhere('s.user = :user')
            ->setParameter('user', $user)
            ->orderBy('s.createdAt', 'DESC')
            ->setFirstResult($offset)
            ->setMaxResults($limit);

        if ($status) {
            $queryBuilder->andWhere('s.status = :status')
                ->setParameter('status', $status);
        }

        if ($billingCycle) {
            $queryBuilder->andWhere('s.billingCycle = :billingCycle')
                ->setParameter('billingCycle', $billingCycle);
        }

        if ($startDate) {
            $queryBuilder->andWhere('s.createdAt >= :startDate')
                ->setParameter('startDate', $startDate);
        }

        if ($endDate) {
            $queryBuilder->andWhere('s.createdAt <= :endDate')
                ->setParameter('endDate', $endDate);
        }

        return $queryBuilder->getQuery()->getResult();
    }

    public function getSubscriptionStats(): array
    {
        $now = new \DateTimeImmutable();
        
        // Statistiques globales
        $stats = [
            'total' => (int) $this->createQueryBuilder('s')
                ->select('COUNT(s.id)')
                ->getQuery()
                ->getSingleScalarResult(),
            'active' => (int) $this->createQueryBuilder('s')
                ->select('COUNT(s.id)')
                ->where('s.status = :status')
                ->andWhere('(s.endsAt IS NULL OR s.endsAt > :now)')
                ->setParameter('status', 'active')
                ->setParameter('now', $now)
                ->getQuery()
                ->getSingleScalarResult(),
            'trial' => (int) $this->createQueryBuilder('s')
                ->select('COUNT(s.id)')
                ->where('s.status = :status')
                ->andWhere('s.trialEndsAt > :now')
                ->setParameter('status', 'trialing')
                ->setParameter('now', $now)
                ->getQuery()
                ->getSingleScalarResult(),
            'cancelled' => (int) $this->createQueryBuilder('s')
                ->select('COUNT(s.id)')
                ->where('s.status = :status')
                ->andWhere('s.endsAt > :now')
                ->setParameter('status', 'cancelled')
                ->setParameter('now', $now)
                ->getQuery()
                ->getSingleScalarResult(),
            'expired' => (int) $this->createQueryBuilder('s')
                ->select('COUNT(s.id)')
                ->where('s.endsAt < :now')
                ->andWhere('s.status != :status')
                ->setParameter('now', $now)
                ->setParameter('status', 'cancelled')
                ->getQuery()
                ->getSingleScalarResult(),
        ];

        // Répartition par plan
        $plans = $this->createQueryBuilder('s')
            ->select('s.plan, COUNT(s.id) as count')
            ->groupBy('s.plan')
            ->orderBy('count', 'DESC')
            ->getQuery()
            ->getResult();

        $stats['plans'] = $plans;

        // Répartition par cycle de facturation
        $billingCycles = $this->createQueryBuilder('s')
            ->select('s.billingCycle, COUNT(s.id) as count')
            ->groupBy('s.billingCycle')
            ->orderBy('count', 'DESC')
            ->getQuery()
            ->getResult();

        $stats['billing_cycles'] = $billingCycles;

        return $stats;
    }

    public function cancelSubscription(Subscription $subscription, bool $immediate = false): void
    {
        if ($immediate) {
            $subscription->setStatus('cancelled');
            $subscription->setEndsAt(new \DateTimeImmutable());
        } else {
            // Annulation à la fin de la période de facturation actuelle
            $subscription->setStatus('cancelled');
            $subscription->setAutoRenew(false);
        }

        $this->getEntityManager()->flush();
    }

    public function updateNextBillingDate(Subscription $subscription): void
    {
        $subscription->updateNextBillingDate();
        $this->getEntityManager()->flush();
    }

    public function findSubscriptionsForRenewal(\DateTimeInterface $date): array
    {
        return $this->createQueryBuilder('s')
            ->andWhere('s.autoRenew = :autoRenew')
            ->andWhere('s.endsAt <= :date')
            ->andWhere('s.status = :status')
            ->setParameter('autoRenew', true)
            ->setParameter('date', $date)
            ->setParameter('status', 'active')
            ->getQuery()
            ->getResult();
    }
}
