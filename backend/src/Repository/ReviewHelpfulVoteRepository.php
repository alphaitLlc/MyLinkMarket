<?php

namespace App\Repository;

use App\Entity\Review;
use App\Entity\ReviewHelpfulVote;
use App\Entity\User;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<ReviewHelpfulVote>
 */
class ReviewHelpfulVoteRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, ReviewHelpfulVote::class);
    }

    public function save(ReviewHelpfulVote $entity, bool $flush = false): void
    {
        $this->getEntityManager()->persist($entity);

        if ($flush) {
            $this->getEntityManager()->flush();
        }
    }

    public function remove(ReviewHelpfulVote $entity, bool $flush = false): void
    {
        $this->getEntityManager()->remove($entity);

        if ($flush) {
            $this->getEntityManager()->flush();
        }
    }

    public function findUserVote(User $user, Review $review): ?ReviewHelpfulVote
    {
        return $this->createQueryBuilder('v')
            ->where('v.user = :user')
            ->andWhere('v.review = :review')
            ->setParameter('user', $user)
            ->setParameter('review', $review)
            ->getQuery()
            ->getOneOrNullResult();
    }

    public function countHelpfulVotes(Review $review): int
    {
        return (int) $this->createQueryBuilder('v')
            ->select('COUNT(v.id)')
            ->where('v.review = :review')
            ->andWhere('v.isHelpful = :isHelpful')
            ->setParameter('review', $review)
            ->setParameter('isHelpful', true)
            ->getQuery()
            ->getSingleScalarResult();
    }

    public function countUnhelpfulVotes(Review $review): int
    {
        return (int) $this->createQueryBuilder('v')
            ->select('COUNT(v.id)')
            ->where('v.review = :review')
            ->andWhere('v.isHelpful = :isHelpful')
            ->setParameter('review', $review)
            ->setParameter('isHelpful', false)
            ->getQuery()
            ->getSingleScalarResult();
    }

    public function updateVote(Review $review, User $user, bool $isHelpful): void
    {
        $vote = $this->findUserVote($user, $review);
        
        if (!$vote) {
            $vote = new ReviewHelpfulVote();
            $vote->setReview($review);
            $vote->setUser($user);
        } else if ($vote->isHelpful() === $isHelpful) {
            // Si le vote est le même, on le supprime
            $this->remove($vote, true);
            return;
        }
        
        $vote->setIsHelpful($isHelpful);
        $vote->setVotedAt(new \DateTimeImmutable());
        
        $this->save($vote, true);
    }

    public function findUserVotes(User $user, array $reviewIds): array
    {
        if (empty($reviewIds)) {
            return [];
        }

        $results = $this->createQueryBuilder('v')
            ->select('IDENTITY(v.review) as review_id', 'v.isHelpful')
            ->where('v.user = :user')
            ->andWhere('v.review IN (:reviewIds)')
            ->setParameter('user', $user)
            ->setParameter('reviewIds', $reviewIds)
            ->getQuery()
            ->getArrayResult();

        $votes = [];
        foreach ($results as $result) {
            $votes[$result['review_id']] = $result['isHelpful'];
        }

        return $votes;
    }

    public function getVoteStats(Review $review): array
    {
        $result = $this->createQueryBuilder('v')
            ->select([
                'COUNT(v.id) as total_votes',
                'SUM(CASE WHEN v.isHelpful = true THEN 1 ELSE 0 END) as helpful_votes',
                'SUM(CASE WHEN v.isHelpful = false THEN 1 ELSE 0 END) as unhelpful_votes',
            ])
            ->where('v.review = :review')
            ->setParameter('review', $review)
            ->getQuery()
            ->getOneOrNullResult();

        return [
            'total_votes' => (int) ($result['total_votes'] ?? 0),
            'helpful_votes' => (int) ($result['helpful_votes'] ?? 0),
            'unhelpful_votes' => (int) ($result['unhelpful_votes'] ?? 0),
        ];
    }

    public function removeVotesForReview(Review $review): void
    {
        $this->createQueryBuilder('v')
            ->delete()
            ->where('v.review = :review')
            ->setParameter('review', $review)
            ->getQuery()
            ->execute();
    }
}
