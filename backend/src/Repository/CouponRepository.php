<?php

namespace App\Repository;

use App\Entity\Coupon;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Coupon>
 *
 * @method Coupon|null find($id, $lockMode = null, $lockVersion = null)
 * @method Coupon|null findOneBy(array $criteria, array $orderBy = null)
 * @method Coupon[]    findAll()
 * @method Coupon[]    findBy(array $criteria, array $orderBy = null, $limit = null, $offset = null)
 */
class CouponRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Coupon::class);
    }

    public function save(Coupon $entity, bool $flush = false): void
    {
        $this->getEntityManager()->persist($entity);

        if ($flush) {
            $this->getEntityManager()->flush();
        }
    }

    public function remove(Coupon $entity, bool $flush = false): void
    {
        $this->getEntityManager()->remove($entity);

        if ($flush) {
            $this->getEntityManager()->flush();
        }
    }

    public function findActiveCoupons(): array
    {
        $now = new \DateTimeImmutable();
        
        return $this->createQueryBuilder('c')
            ->andWhere('c.isActive = :isActive')
            ->andWhere('c.startsAt <= :now')
            ->andWhere('(c.endsAt IS NULL OR c.endsAt > :now)')
            ->andWhere('c.maxUses IS NULL OR c.usedCount < c.maxUses')
            ->setParameter('isActive', true)
            ->setParameter('now', $now)
            ->orderBy('c.createdAt', 'DESC')
            ->getQuery()
            ->getResult();
    }

    public function findValidCouponByCode(string $code): ?Coupon
    {
        $now = new \DateTimeImmutable();
        
        return $this->createQueryBuilder('c')
            ->andWhere('c.code = :code')
            ->andWhere('c.isActive = :isActive')
            ->andWhere('c.startsAt <= :now')
            ->andWhere('(c.endsAt IS NULL OR c.endsAt > :now)')
            ->andWhere('c.maxUses IS NULL OR c.usedCount < c.maxUses')
            ->setParameter('code', $code)
            ->setParameter('isActive', true)
            ->setParameter('now', $now)
            ->getQuery()
            ->getOneOrNullResult();
    }

    public function incrementUsedCount(Coupon $coupon, bool $flush = true): void
    {
        $coupon->setUsedCount($coupon->getUsedCount() + 1);
        
        if ($flush) {
            $this->getEntityManager()->flush();
        }
    }

    public function findExpiredCoupons(): array
    {
        $now = new \DateTimeImmutable();
        
        return $this->createQueryBuilder('c')
            ->andWhere('c.endsAt < :now')
            ->andWhere('c.isActive = :isActive')
            ->setParameter('now', $now)
            ->setParameter('isActive', true)
            ->getQuery()
            ->getResult();
    }
}
