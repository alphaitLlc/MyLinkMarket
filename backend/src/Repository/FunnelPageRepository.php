<?php

namespace App\Repository;

use App\Entity\FunnelPage;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<FunnelPage>
 *
 * @method FunnelPage|null find($id, $lockMode = null, $lockVersion = null)
 * @method FunnelPage|null findOneBy(array $criteria, array $orderBy = null)
 * @method FunnelPage[]    findAll()
 * @method FunnelPage[]    findBy(array $criteria, array $orderBy = null, $limit = null, $offset = null)
 */
class FunnelPageRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, FunnelPage::class);
    }

    public function save(FunnelPage $entity, bool $flush = false): void
    {
        $this->getEntityManager()->persist($entity);

        if ($flush) {
            $this->getEntityManager()->flush();
        }
    }

    public function remove(FunnelPage $entity, bool $flush = false): void
    {
        $this->getEntityManager()->remove($entity);

        if ($flush) {
            $this->getEntityManager()->flush();
        }
    }

    public function findPublishedPagesByFunnel(string $funnelId): array
    {
        return $this->createQueryBuilder('fp')
            ->andWhere('fp.funnel = :funnelId')
            ->andWhere('fp.isPublished = :isPublished')
            ->setParameter('funnelId', $funnelId)
            ->setParameter('isPublished', true)
            ->orderBy('fp.position', 'ASC')
            ->getQuery()
            ->getResult();
    }

    public function findLandingPageBySlug(string $slug): ?FunnelPage
    {
        return $this->createQueryBuilder('fp')
            ->andWhere('fp.slug = :slug')
            ->andWhere('fp.isPublished = :isPublished')
            ->andWhere('fp.isLandingPage = :isLandingPage')
            ->setParameter('slug', $slug)
            ->setParameter('isPublished', true)
            ->setParameter('isLandingPage', true)
            ->getQuery()
            ->getOneOrNullResult();
    }

    public function findNextPagePosition(string $funnelId): int
    {
        $result = $this->createQueryBuilder('fp')
            ->select('MAX(fp.position) as max_position')
            ->andWhere('fp.funnel = :funnelId')
            ->setParameter('funnelId', $funnelId)
            ->getQuery()
            ->getSingleScalarResult();

        return $result ? (int)$result + 1 : 0;
    }
}
