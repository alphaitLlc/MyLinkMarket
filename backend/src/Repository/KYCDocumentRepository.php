<?php

namespace App\Repository;

use App\Entity\KYCDocument;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<KYCDocument>
 */
class KYCDocumentRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, KYCDocument::class);
    }

    public function save(KYCDocument $entity, bool $flush = false): void
    {
        $this->getEntityManager()->persist($entity);

        if ($flush) {
            $this->getEntityManager()->flush();
        }
    }

    public function remove(KYCDocument $entity, bool $flush = false): void
    {
        $this->getEntityManager()->remove($entity);

        if ($flush) {
            $this->getEntityManager()->flush();
        }
    }

    /**
     * Find documents by user and status
     *
     * @param User $user
     * @param string|null $status
     * @return KYCDocument[]
     */
    public function findByUserAndStatus($user, ?string $status = null): array
    {
        $qb = $this->createQueryBuilder('k')
            ->andWhere('k.user = :user')
            ->setParameter('user', $user);

        if ($status !== null) {
            $qb->andWhere('k.status = :status')
               ->setParameter('status', $status);
        }

        return $qb->getQuery()->getResult();
    }

    /**
     * Count documents by status
     *
     * @param string|null $status
     * @return int
     */
    public function countByStatus(?string $status = null): int
    {
        $qb = $this->createQueryBuilder('k')
            ->select('COUNT(k.id)');

        if ($status !== null) {
            $qb->where('k.status = :status')
               ->setParameter('status', $status);
        }

        return (int) $qb->getQuery()->getSingleScalarResult();
    }

    /**
     * Find expired documents
     *
     * @return KYCDocument[]
     */
    public function findExpiredDocuments(): array
    {
        return $this->createQueryBuilder('k')
            ->where('k.expiresAt IS NOT NULL')
            ->andWhere('k.expiresAt < :now')
            ->setParameter('now', new \DateTime())
            ->getQuery()
            ->getResult();
    }
}
