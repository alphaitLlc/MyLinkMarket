<?php

namespace App\Repository;

use App\Entity\SocialShare;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<SocialShare>
 */
class SocialShareRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, SocialShare::class);
    }

    public function save(SocialShare $entity, bool $flush = false): void
    {
        $this->getEntityManager()->persist($entity);

        if ($flush) {
            $this->getEntityManager()->flush();
        }
    }

    public function remove(SocialShare $entity, bool $flush = false): void
    {
        $this->getEntityManager()->remove($entity);

        if ($flush) {
            $this->getEntityManager()->flush();
        }
    }

    /**
     * Get shares by entity type and ID
     */
    public function findByEntity(string $entityType, string $entityId): array
    {
        return $this->createQueryBuilder('s')
            ->andWhere('s.entityType = :entityType')
            ->andWhere('s.entityId = :entityId')
            ->setParameter('entityType', $entityType)
            ->setParameter('entityId', $entityId)
            ->orderBy('s.createdAt', 'DESC')
            ->getQuery()
            ->getResult();
    }

    /**
     * Get shares by platform
     */
    public function findByPlatform(string $platform): array
    {
        return $this->createQueryBuilder('s')
            ->andWhere('s.platform = :platform')
            ->setParameter('platform', $platform)
            ->orderBy('s.createdAt', 'DESC')
            ->getQuery()
            ->getResult();
    }

    /**
     * Get share statistics by entity
     */
    public function getShareStatsByEntity(string $entityType, string $entityId): array
    {
        $qb = $this->createQueryBuilder('s')
            ->select('s.platform, COUNT(s.id) as shareCount, MAX(s.clickCount) as totalClicks')
            ->andWhere('s.entityType = :entityType')
            ->andWhere('s.entityId = :entityId')
            ->setParameter('entityType', $entityType)
            ->setParameter('entityId', $entityId)
            ->groupBy('s.platform');

        return $qb->getQuery()->getResult();
    }

    /**
     * Get most shared entities
     */
    public function findMostSharedEntities(string $entityType, int $limit = 10): array
    {
        return $this->createQueryBuilder('s')
            ->select('s.entityId, COUNT(s.id) as shareCount, MAX(s.clickCount) as totalClicks')
            ->andWhere('s.entityType = :entityType')
            ->setParameter('entityType', $entityType)
            ->groupBy('s.entityId')
            ->orderBy('shareCount', 'DESC')
            ->setMaxResults($limit)
            ->getQuery()
            ->getResult();
    }
}
