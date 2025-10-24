<?php

namespace App\Repository;

use App\Entity\Funnel;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Funnel>
 *
 * @method Funnel|null find($id, $lockMode = null, $lockVersion = null)
 * @method Funnel|null findOneBy(array $criteria, array $orderBy = null)
 * @method Funnel[]    findAll()
 * @method Funnel[]    findBy(array $criteria, array $orderBy = null, $limit = null, $offset = null)
 */
class FunnelRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Funnel::class);
    }

    public function save(Funnel $entity, bool $flush = false): void
    {
        $this->getEntityManager()->persist($entity);

        if ($flush) {
            $this->getEntityManager()->flush();
        }
    }

    public function remove(Funnel $entity, bool $flush = false): void
    {
        $this->getEntityManager()->remove($entity);

        if ($flush) {
            $this->getEntityManager()->flush();
        }
    }

    public function findActiveFunnels(): array
    {
        return $this->createQueryBuilder('f')
            ->andWhere('f.isActive = :isActive')
            ->andWhere('f.publishedAt <= :now')
            ->andWhere('(f.endsAt IS NULL OR f.endsAt > :now)')
            ->setParameter('isActive', true)
            ->setParameter('now', new \DateTimeImmutable())
            ->orderBy('f.position', 'ASC')
            ->getQuery()
            ->getResult();
    }

    public function findFunnelsByUser(string $userId): array
    {
        return $this->createQueryBuilder('f')
            ->andWhere('f.user = :userId')
            ->setParameter('userId', $userId)
            ->orderBy('f.createdAt', 'DESC')
            ->getQuery()
            ->getResult();
    }
}
