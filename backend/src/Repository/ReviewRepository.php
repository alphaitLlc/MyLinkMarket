<?php

namespace App\Repository;

use App\Entity\Product;
use App\Entity\Review;
use App\Entity\User;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Review>
 */
class ReviewRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Review::class);
    }

    public function save(Review $entity, bool $flush = false): void
    {
        $this->getEntityManager()->persist($entity);

        if ($flush) {
            $this->getEntityManager()->flush();
        }
    }

    public function remove(Review $entity, bool $flush = false): void
    {
        $this->getEntityManager()->remove($entity);

        if ($flush) {
            $this->getEntityManager()->flush();
        }
    }

    public function findProductReviews(
        Product $product,
        ?int $limit = null,
        ?int $offset = null,
        ?string $sortBy = 'createdAt',
        string $order = 'DESC',
        ?int $minRating = null,
        ?bool $withImages = null,
        ?bool $isVerified = null
    ): array {
        $queryBuilder = $this->createQueryBuilder('r')
            ->leftJoin('r.user', 'u')
            ->addSelect('u')
            ->leftJoin('r.helpfulVotes', 'hv')
            ->addSelect('COUNT(hv.id) as helpfulVotesCount')
            ->where('r.product = :product')
            ->andWhere('r.status = :status')
            ->setParameter('product', $product)
            ->setParameter('status', 'approved')
            ->groupBy('r.id')
            ->orderBy('r.' . $sortBy, $order);

        if ($minRating !== null) {
            $queryBuilder->andWhere('r.rating >= :minRating')
                ->setParameter('minRating', $minRating);
        }

        if ($withImages === true) {
            $queryBuilder->andWhere('r.images IS NOT NULL AND r.images != :emptyArray')
                ->setParameter('emptyArray', json_encode([]));
        }

        if ($isVerified !== null) {
            $queryBuilder->andWhere('r.isVerifiedPurchase = :isVerified')
                ->setParameter('isVerified', $isVerified);
        }

        if ($limit !== null) {
            $queryBuilder->setMaxResults($limit);
        }

        if ($offset !== null) {
            $queryBuilder->setFirstResult($offset);
        }

        return $queryBuilder->getQuery()->getResult();
    }

    public function findUserReviews(
        User $user,
        ?string $status = null,
        ?int $limit = null,
        ?int $offset = null
    ): array {
        $queryBuilder = $this->createQueryBuilder('r')
            ->leftJoin('r.product', 'p')
            ->addSelect('p')
            ->where('r.user = :user')
            ->setParameter('user', $user)
            ->orderBy('r.createdAt', 'DESC');

        if ($status !== null) {
            $queryBuilder->andWhere('r.status = :status')
                ->setParameter('status', $status);
        }

        if ($limit !== null) {
            $queryBuilder->setMaxResults($limit);
        }

        if ($offset !== null) {
            $queryBuilder->setFirstResult($offset);
        }

        return $queryBuilder->getQuery()->getResult();
    }

    public function getProductRatingStats(Product $product): array
    {
        $result = $this->createQueryBuilder('r')
            ->select([
                'COUNT(r.id) as total_reviews',
                'AVG(r.rating) as average_rating',
                'SUM(CASE WHEN r.rating = 5 THEN 1 ELSE 0 END) as five_star',
                'SUM(CASE WHEN r.rating = 4 THEN 1 ELSE 0 END) as four_star',
                'SUM(CASE WHEN r.rating = 3 THEN 1 ELSE 0 END) as three_star',
                'SUM(CASE WHEN r.rating = 2 THEN 1 ELSE 0 END) as two_star',
                'SUM(CASE WHEN r.rating = 1 THEN 1 ELSE 0 END) as one_star',
                'SUM(CASE WHEN r.images IS NOT NULL AND r.images != :emptyArray THEN 1 ELSE 0 END) as with_images',
                'SUM(CASE WHEN r.isVerifiedPurchase = true THEN 1 ELSE 0 END) as verified_purchase'
            ])
            ->where('r.product = :product')
            ->andWhere('r.status = :status')
            ->setParameter('product', $product)
            ->setParameter('status', 'approved')
            ->setParameter('emptyArray', json_encode([]))
            ->getQuery()
            ->getOneOrNullResult();

        if (!$result) {
            return [
                'total_reviews' => 0,
                'average_rating' => 0,
                'rating_distribution' => [
                    '5' => 0,
                    '4' => 0,
                    '3' => 0,
                    '2' => 0,
                    '1' => 0,
                ],
                'with_images' => 0,
                'verified_purchase' => 0,
            ];
        }

        $total = $result['total_reviews'];
        $ratingDistribution = [
            '5' => $total > 0 ? round(($result['five_star'] / $total) * 100) : 0,
            '4' => $total > 0 ? round(($result['four_star'] / $total) * 100) : 0,
            '3' => $total > 0 ? round(($result['three_star'] / $total) * 100) : 0,
            '2' => $total > 0 ? round(($result['two_star'] / $total) * 100) : 0,
            '1' => $total > 0 ? round(($result['one_star'] / $total) * 100) : 0,
        ];

        return [
            'total_reviews' => (int) $result['total_reviews'],
            'average_rating' => round((float) $result['average_rating'], 1),
            'rating_distribution' => $ratingDistribution,
            'with_images' => (int) $result['with_images'],
            'verified_purchase' => (int) $result['verified_purchase'],
        ];
    }

    public function findPendingReviews(\DateTimeInterface $olderThan = null): array
    {
        $queryBuilder = $this->createQueryBuilder('r')
            ->leftJoin('r.product', 'p')
            ->addSelect('p')
            ->leftJoin('r.user', 'u')
            ->addSelect('u')
            ->where('r.status = :status')
            ->setParameter('status', 'pending')
            ->orderBy('r.createdAt', 'ASC');

        if ($olderThan) {
            $queryBuilder->andWhere('r.createdAt < :olderThan')
                ->setParameter('olderThan', $olderThan);
        }

        return $queryBuilder->getQuery()->getResult();
    }

    public function findRecentApprovedReviews(int $limit = 5): array
    {
        return $this->createQueryBuilder('r')
            ->leftJoin('r.product', 'p')
            ->addSelect('p')
            ->leftJoin('r.user', 'u')
            ->addSelect('u')
            ->where('r.status = :status')
            ->andWhere('r.rating >= :minRating')
            ->orderBy('r.createdAt', 'DESC')
            ->setParameter('status', 'approved')
            ->setParameter('minRating', 4)
            ->setMaxResults($limit)
            ->getQuery()
            ->getResult();
    }

    public function incrementHelpfulVotes(Review $review, int $increment = 1): void
    {
        $this->createQueryBuilder('r')
            ->update()
            ->set('r.helpfulVotesCount', 'r.helpfulVotesCount + :increment')
            ->where('r = :review')
            ->setParameter('increment', $increment)
            ->setParameter('review', $review)
            ->getQuery()
            ->execute();
    }

    public function hasUserReviewedProduct(User $user, Product $product): bool
    {
        $count = $this->createQueryBuilder('r')
            ->select('COUNT(r.id)')
            ->where('r.user = :user')
            ->andWhere('r.product = :product')
            ->setParameter('user', $user)
            ->setParameter('product', $product)
            ->getQuery()
            ->getSingleScalarResult();

        return $count > 0;
    }
}
