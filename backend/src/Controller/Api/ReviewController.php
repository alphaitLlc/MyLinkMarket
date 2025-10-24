<?php

namespace App\Controller\Api;

use App\Entity\Product;
use App\Entity\Review;
use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\Validator\Validator\ValidatorInterface;

#[Route('/api/reviews')]
class ReviewController extends AbstractController
{
    private EntityManagerInterface $entityManager;
    private Security $security;
    private ValidatorInterface $validator;

    public function __construct(
        EntityManagerInterface $entityManager,
        Security $security,
        ValidatorInterface $validator
    ) {
        $this->entityManager = $entityManager;
        $this->security = $security;
        $this->validator = $validator;
    }

    #[Route('/product/{id}', name: 'api_reviews_by_product', methods: ['GET'])]
    public function getByProduct(Product $product, Request $request): JsonResponse
    {
        $page = $request->query->getInt('page', 1);
        $limit = $request->query->getInt('limit', 10);
        $sort = $request->query->get('sort', 'newest');

        $queryBuilder = $this->entityManager->createQueryBuilder()
            ->select('r')
            ->from(Review::class, 'r')
            ->where('r.product = :product')
            ->andWhere('r.status = :status')
            ->setParameter('product', $product)
            ->setParameter('status', Review::STATUS_APPROVED);

        // Trier les avis
        switch ($sort) {
            case 'highest':
                $queryBuilder->orderBy('r.rating', 'DESC');
                break;
            case 'lowest':
                $queryBuilder->orderBy('r.rating', 'ASC');
                break;
            case 'newest':
            default:
                $queryBuilder->orderBy('r.createdAt', 'DESC');
                break;
        }

        // Pagination
        $offset = ($page - 1) * $limit;
        $reviews = $queryBuilder
            ->setFirstResult($offset)
            ->setMaxResults($limit)
            ->getQuery()
            ->getResult();

        $total = $this->entityManager->createQueryBuilder()
            ->select('COUNT(r.id)')
            ->from(Review::class, 'r')
            ->where('r.product = :product')
            ->andWhere('r.status = :status')
            ->setParameter('product', $product)
            ->setParameter('status', Review::STATUS_APPROVED)
            ->getQuery()
            ->getSingleScalarResult();

        // Calculer la note moyenne
        $avgRating = $this->entityManager->createQueryBuilder()
            ->select('AVG(r.rating) as avgRating')
            ->from(Review::class, 'r')
            ->where('r.product = :product')
            ->andWhere('r.status = :status')
            ->setParameter('product', $product)
            ->setParameter('status', Review::STATUS_APPROVED)
            ->getQuery()
            ->getSingleScalarResult();

        $avgRating = $avgRating ? round((float) $avgRating, 1) : 0;

        // Compter les étoiles
        $ratingCounts = $this->entityManager->createQueryBuilder()
            ->select('r.rating, COUNT(r.id) as count')
            ->from(Review::class, 'r')
            ->where('r.product = :product')
            ->andWhere('r.status = :status')
            ->groupBy('r.rating')
            ->setParameter('product', $product)
            ->setParameter('status', Review::STATUS_APPROVED)
            ->getQuery()
            ->getResult();

        $ratingDistribution = [
            5 => 0,
            4 => 0,
            3 => 0,
            2 => 0,
            1 => 0,
        ];

        foreach ($ratingCounts as $count) {
            $ratingDistribution[(int) $count['rating']] = (int) $count['count'];
        }

        // Vérifier si l'utilisateur peut laisser un avis
        $canReview = false;
        $user = $this->security->getUser();
        if ($user) {
            $hasPurchased = $this->hasUserPurchasedProduct($user, $product);
            $hasReviewed = $this->hasUserReviewedProduct($user, $product);
            $canReview = $hasPurchased && !$hasReviewed;
        }

        return $this->json([
            'success' => true,
            'data' => [
                'reviews' => array_map([$this, 'serializeReview'], $reviews),
                'pagination' => [
                    'page' => $page,
                    'limit' => $limit,
                    'total' => (int) $total,
                    'pages' => ceil($total / $limit),
                ],
                'stats' => [
                    'average_rating' => $avgRating,
                    'total_reviews' => (int) $total,
                    'rating_distribution' => $ratingDistribution,
                ],
                'can_review' => $canReview,
            ],
        ]);
    }

    #[Route('', name: 'api_reviews_create', methods: ['POST'])]
    public function create(Request $request): JsonResponse
    {
        $user = $this->security->getUser();
        if (!$user) {
            return $this->json([
                'success' => false,
                'message' => 'Authentication required',
            ], 401);
        }

        $data = json_decode($request->getContent(), true);
        $productId = $data['product_id'] ?? null;
        $rating = $data['rating'] ?? null;
        $comment = $data['comment'] ?? '';

        if (!$productId || !$rating) {
            return $this->json([
                'success' => false,
                'message' => 'Product ID and rating are required',
            ], 400);
        }

        $product = $this->entityManager->getRepository(Product::class)->find($productId);
        if (!$product) {
            return $this->json([
                'success' => false,
                'message' => 'Product not found',
            ], 404);
        }

        // Vérifier si l'utilisateur a acheté le produit
        if (!$this->hasUserPurchasedProduct($user, $product)) {
            return $this->json([
                'success' => false,
                'message' => 'You can only review products you have purchased',
            ], 403);
        }

        // Vérifier si l'utilisateur a déjà laissé un avis
        if ($this->hasUserReviewedProduct($user, $product)) {
            return $this->json([
                'success' => false,
                'message' => 'You have already reviewed this product',
            ], 400);
        }

        // Créer l'avis
        $review = new Review();
        $review->setUser($user);
        $review->setProduct($product);
        $review->setRating((int) $rating);
        $review->setComment($comment);
        $review->setStatus(Review::STATUS_PENDING); // En attente de modération
        $review->setCreatedAt(new \DateTimeImmutable());

        // Valider l'entité
        $errors = $this->validator->validate($review);
        if (count($errors) > 0) {
            $errorMessages = [];
            foreach ($errors as $error) {
                $errorMessages[$error->getPropertyPath()] = $error->getMessage();
            }
            
            return $this->json([
                'success' => false,
                'errors' => $errorMessages,
            ], 400);
        }

        $this->entityManager->persist($review);
        $this->entityManager->flush();

        // Mettre à jour la note moyenne du produit
        $this->updateProductRating($product);

        return $this->json([
            'success' => true,
            'message' => 'Review submitted and pending approval',
            'data' => $this->serializeReview($review),
        ], 201);
    }

    #[Route('/{id}', name: 'api_reviews_update', methods: ['PUT'])]
    public function update(Review $review, Request $request): JsonResponse
    {
        $user = $this->security->getUser();
        if (!$user || $review->getUser() !== $user) {
            return $this->json([
                'success' => false,
                'message' => 'You are not authorized to update this review',
            ], 403);
        }

        $data = json_decode($request->getContent(), true);

        if (isset($data['rating'])) {
            $review->setRating((int) $data['rating']);
        }
        
        if (isset($data['comment'])) {
            $review->setComment($data['comment']);
        }

        $review->setUpdatedAt(new \DateTimeImmutable());
        $review->setStatus(Review::STATUS_PENDING); // Remettre en attente de modération

        // Valider l'entité
        $errors = $this->validator->validate($review);
        if (count($errors) > 0) {
            $errorMessages = [];
            foreach ($errors as $error) {
                $errorMessages[$error->getPropertyPath()] = $error->getMessage();
            }
            
            return $this->json([
                'success' => false,
                'errors' => $errorMessages,
            ], 400);
        }

        $this->entityManager->flush();

        // Mettre à jour la note moyenne du produit
        $this->updateProductRating($review->getProduct());

        return $this->json([
            'success' => true,
            'message' => 'Review updated and pending approval',
            'data' => $this->serializeReview($review),
        ]);
    }

    #[Route('/{id}', name: 'api_reviews_delete', methods: ['DELETE'])]
    public function delete(Review $review): JsonResponse
    {
        $user = $this->security->getUser();
        if (!$user || $review->getUser() !== $user) {
            return $this->json([
                'success' => false,
                'message' => 'You are not authorized to delete this review',
            ], 403);
        }

        $product = $review->getProduct();
        $this->entityManager->remove($review);
        $this->entityManager->flush();

        // Mettre à jour la note moyenne du produit
        $this->updateProductRating($product);

        return $this->json([
            'success' => true,
            'message' => 'Review deleted successfully',
        ]);
    }

    private function hasUserPurchasedProduct(User $user, Product $product): bool
    {
        $count = $this->entityManager->createQueryBuilder()
            ->select('COUNT(o.id)')
            ->from('App\Entity\Order', 'o')
            ->join('o.items', 'oi')
            ->where('o.user = :user')
            ->andWhere('o.status IN (:statuses)')
            ->andWhere('oi.product = :product')
            ->setParameter('user', $user)
            ->setParameter('statuses', [Order::STATUS_COMPLETED, Order::STATUS_DELIVERED])
            ->setParameter('product', $product)
            ->getQuery()
            ->getSingleScalarResult();

        return $count > 0;
    }

    private function hasUserReviewedProduct(User $user, Product $product): bool
    {
        $count = $this->entityManager->createQueryBuilder()
            ->select('COUNT(r.id)')
            ->from('App\Entity\Review', 'r')
            ->where('r.user = :user')
            ->andWhere('r.product = :product')
            ->setParameter('user', $user)
            ->setParameter('product', $product)
            ->getQuery()
            ->getSingleScalarResult();

        return $count > 0;
    }

    private function updateProductRating(Product $product): void
    {
        $result = $this->entityManager->createQueryBuilder()
            ->select('AVG(r.rating) as avgRating', 'COUNT(r.id) as reviewCount')
            ->from('App\Entity\Review', 'r')
            ->where('r.product = :product')
            ->andWhere('r.status = :status')
            ->setParameter('product', $product)
            ->setParameter('status', Review::STATUS_APPROVED)
            ->getQuery()
            ->getSingleResult();

        $product->setRating($result['avgRating'] ? round((float) $result['avgRating'], 1) : 0);
        $product->setReviewCount((int) $result['reviewCount']);
        $this->entityManager->flush();
    }

    private function serializeReview(Review $review): array
    {
        $user = $review->getUser();
        
        return [
            'id' => $review->getId(),
            'rating' => $review->getRating(),
            'comment' => $review->getComment(),
            'status' => $review->getStatus(),
            'created_at' => $review->getCreatedAt() ? $review->getCreatedAt()->format('Y-m-d H:i:s') : null,
            'updated_at' => $review->getUpdatedAt() ? $review->getUpdatedAt()->format('Y-m-d H:i:s') : null,
            'user' => [
                'id' => $user->getId(),
                'name' => $user->getFullName(),
                'avatar' => $user->getAvatar(),
            ],
        ];
    }
}
