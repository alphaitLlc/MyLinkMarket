<?php

namespace App\Controller\Api;

use App\Entity\ProductReview;
use App\Entity\ReviewHelpfulVote;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Bundle\SecurityBundle\Security;

#[Route('/api/reviews')]
class ReviewHelpfulVoteController extends AbstractController
{
    private EntityManagerInterface $entityManager;
    private Security $security;

    public function __construct(EntityManagerInterface $entityManager, Security $security)
    {
        $this->entityManager = $entityManager;
        $this->security = $security;
    }

    #[Route('/{reviewId}/helpful-votes', name: 'api_review_helpful_votes_list', methods: ['GET'])]
    public function listHelpfulVotes(int $reviewId, Request $request): JsonResponse
    {
        $review = $this->entityManager->getRepository(ProductReview::class)->find($reviewId);
        
        if (!$review) {
            return $this->json([
                'success' => false,
                'message' => 'Avis non trouvé',
            ], 404);
        }

        $page = $request->query->getInt('page', 1);
        $limit = $request->query->getInt('limit', 20);
        
        $queryBuilder = $this->entityManager->createQueryBuilder()
            ->select('v')
            ->from(ReviewHelpfulVote::class, 'v')
            ->where('v.review = :review')
            ->setParameter('review', $review)
            ->orderBy('v.createdAt', 'DESC');
        
        $total = (clone $queryBuilder)->select('COUNT(v.id)')->getQuery()->getSingleScalarResult();
        
        $votes = $queryBuilder->setFirstResult(($page - 1) * $limit)
            ->setMaxResults($limit)
            ->getQuery()
            ->getResult();
        
        return $this->json([
            'success' => true,
            'data' => array_map([$this, 'serializeVote'], $votes),
            'meta' => [
                'total' => (int) $total,
                'page' => $page,
                'limit' => $limit,
                'pages' => ceil($total / $limit),
            ],
        ]);
    }

    #[Route('/{reviewId}/helpful-votes/toggle', name: 'api_review_helpful_votes_toggle', methods: ['POST'])]
    public function toggleHelpfulVote(int $reviewId, Request $request): JsonResponse
    {
        $user = $this->security->getUser();
        $review = $this->entityManager->getRepository(ProductReview::class)->find($reviewId);
        
        if (!$review) {
            return $this->json([
                'success' => false,
                'message' => 'Avis non trouvé',
            ], 404);
        }
        
        if ($review->getUser() === $user) {
            return $this->json([
                'success' => false,
                'message' => 'Vous ne pouvez pas voter pour votre propre avis',
            ], 400);
        }
        
        $vote = $this->entityManager->getRepository(ReviewHelpfulVote::class)->findOneBy([
            'review' => $review,
            'user' => $user,
        ]);
        
        if ($vote) {
            // Si le vote existe déjà, on le supprime
            $this->entityManager->remove($vote);
            $action = 'removed';
        } else {
            // Sinon, on crée un nouveau vote
            $vote = new ReviewHelpfulVote();
            $vote->setReview($review);
            $vote->setUser($user);
            $vote->setCreatedAt(new \DateTimeImmutable());
            
            $this->entityManager->persist($vote);
            $action = 'added';
        }
        
        $this->entityManager->flush();
        
        // Rafraîchir l'entité pour obtenir le nombre de votes à jour
        $this->entityManager->refresh($review);
        
        return $this->json([
            'success' => true,
            'data' => [
                'action' => $action,
                'helpful_count' => $review->getHelpfulVotes()->count(),
                'has_voted' => $action === 'added',
            ],
        ]);
    }
    
    #[Route('/{reviewId}/helpful-votes/status', name: 'api_review_helpful_votes_status', methods: ['GET'])]
    public function getVoteStatus(int $reviewId): JsonResponse
    {
        $user = $this->security->getUser();
        $review = $this->entityManager->getRepository(ProductReview::class)->find($reviewId);
        
        if (!$review) {
            return $this->json([
                'success' => false,
                'message' => 'Avis non trouvé',
            ], 404);
        }
        
        $hasVoted = false;
        if ($user) {
            $vote = $this->entityManager->getRepository(ReviewHelpfulVote::class)->findOneBy([
                'review' => $review,
                'user' => $user,
            ]);
            $hasVoted = $vote !== null;
        }
        
        return $this->json([
            'success' => true,
            'data' => [
                'helpful_count' => $review->getHelpfulVotes()->count(),
                'has_voted' => $hasVoted,
            ],
        ]);
    }
    
    #[Route('/{reviewId}/helpful-votes', name: 'api_review_helpful_votes_remove', methods: ['DELETE'])]
    public function removeHelpfulVote(int $reviewId): JsonResponse
    {
        $user = $this->security->getUser();
        $review = $this->entityManager->getRepository(ProductReview::class)->find($reviewId);
        
        if (!$review) {
            return $this->json([
                'success' => false,
                'message' => 'Avis non trouvé',
            ], 404);
        }
        
        $vote = $this->entityManager->getRepository(ReviewHelpfulVote::class)->findOneBy([
            'review' => $review,
            'user' => $user,
        ]);
        
        if (!$vote) {
            return $this->json([
                'success' => false,
                'message' => 'Vous n\'avez pas encore voté pour cet avis',
            ], 400);
        }
        
        $this->entityManager->remove($vote);
        $this->entityManager->flush();
        
        // Rafraîchir l'entité pour obtenir le nombre de votes à jour
        $this->entityManager->refresh($review);
        
        return $this->json([
            'success' => true,
            'data' => [
                'helpful_count' => $review->getHelpfulVotes()->count(),
                'has_voted' => false,
            ],
            'message' => 'Vote supprimé avec succès',
        ]);
    }
    
    private function serializeVote(ReviewHelpfulVote $vote): array
    {
        return [
            'id' => $vote->getId(),
            'user' => [
                'id' => $vote->getUser()->getId(),
                'username' => $vote->getUser()->getUsername(),
                'full_name' => $vote->getUser()->getFullName(),
                'avatar' => $vote->getUser()->getAvatarUrl(),
            ],
            'review_id' => $vote->getReview()->getId(),
            'created_at' => $vote->getCreatedAt() ? $vote->getCreatedAt()->format('Y-m-d\TH:i:sP') : null,
        ];
    }
}
