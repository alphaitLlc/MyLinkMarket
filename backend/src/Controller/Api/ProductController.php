<?php

namespace App\Controller\Api;

use App\Entity\Product;
use App\Entity\Category;
use App\Entity\Review;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Annotation\Route;
use Knp\Component\Pager\PaginatorInterface;
use Symfony\Component\Validator\Validator\ValidatorInterface;

#[Route('/api/products')]
class ProductController extends AbstractController
{
    private EntityManagerInterface $entityManager;
    private ValidatorInterface $validator;

    public function __construct(EntityManagerInterface $entityManager, ValidatorInterface $validator)
    {
        $this->entityManager = $entityManager;
        $this->validator = $validator;
    }

    #[Route('', name: 'api_products_list', methods: ['GET'])]
    public function index(Request $request, PaginatorInterface $paginator): JsonResponse
    {
        $queryBuilder = $this->entityManager->createQueryBuilder()
            ->select('p', 'c', 'i')
            ->from(Product::class, 'p')
            ->leftJoin('p.category', 'c')
            ->leftJoin('p.images', 'i')
            ->where('p.isActive = :isActive')
            ->setParameter('isActive', true);

        // Filtrage par catégorie
        if ($categoryId = $request->query->get('category')) {
            $queryBuilder->andWhere('c.id = :categoryId')
                ->setParameter('categoryId', $categoryId);
        }

        // Filtrage par recherche
        if ($search = $request->query->get('search')) {
            $queryBuilder->andWhere('p.name LIKE :search OR p.description LIKE :search')
                ->setParameter('search', '%' . $search . '%');
        }

        // Filtrage par prix
        if ($minPrice = $request->query->get('minPrice')) {
            $queryBuilder->andWhere('p.price >= :minPrice')
                ->setParameter('minPrice', $minPrice);
        }

        if ($maxPrice = $request->query->get('maxPrice')) {
            $queryBuilder->andWhere('p.price <= :maxPrice')
                ->setParameter('maxPrice', $maxPrice);
        }

        // Tri
        $sort = $request->query->get('sort', 'createdAt');
        $direction = $request->query->get('direction', 'DESC');
        $queryBuilder->orderBy('p.' . $sort, $direction);

        // Pagination
        $page = $request->query->getInt('page', 1);
        $limit = $request->query->getInt('limit', 12);
        
        $pagination = $paginator->paginate(
            $queryBuilder->getQuery(),
            $page,
            $limit
        );

        $products = [];
        foreach ($pagination->getItems() as $product) {
            $products[] = $this->serializeProduct($product);
        }

        return $this->json([
            'success' => true,
            'data' => $products,
            'pagination' => [
                'current_page' => $pagination->getCurrentPageNumber(),
                'items_per_page' => $pagination->getItemNumberPerPage(),
                'total_items' => $pagination->getTotalItemCount(),
                'total_pages' => ceil($pagination->getTotalItemCount() / $pagination->getItemNumberPerPage()),
            ],
        ]);
    }

    #[Route('/{id}', name: 'api_products_show', methods: ['GET'])]
    public function show(int $id): JsonResponse
    {
        $product = $this->entityManager->getRepository(Product::class)->find($id);

        if (!$product) {
            return $this->json([
                'success' => false,
                'message' => 'Produit non trouvé',
            ], 404);
        }

        return $this->json([
            'success' => true,
            'data' => $this->serializeProduct($product, true),
        ]);
    }

    #[Route('/{id}/reviews', name: 'api_products_reviews', methods: ['GET'])]
    public function getReviews(int $id, Request $request, PaginatorInterface $paginator): JsonResponse
    {
        $product = $this->entityManager->getRepository(Product::class)->find($id);

        if (!$product) {
            return $this->json([
                'success' => false,
                'message' => 'Produit non trouvé',
            ], 404);
        }

        $queryBuilder = $this->entityManager->createQueryBuilder()
            ->select('r', 'u')
            ->from(Review::class, 'r')
            ->leftJoin('r.user', 'u')
            ->where('r.product = :product')
            ->andWhere('r.status = :status')
            ->setParameter('product', $product)
            ->setParameter('status', 'approved')
            ->orderBy('r.createdAt', 'DESC');

        // Pagination
        $page = $request->query->getInt('page', 1);
        $limit = $request->query->getInt('limit', 10);
        
        $pagination = $paginator->paginate(
            $queryBuilder->getQuery(),
            $page,
            $limit
        );

        $reviews = [];
        foreach ($pagination->getItems() as $review) {
            $reviews[] = [
                'id' => $review->getId(),
                'rating' => $review->getRating(),
                'comment' => $review->getComment(),
                'createdAt' => $review->getCreatedAt()->format('Y-m-d H:i:s'),
                'user' => [
                    'id' => $review->getUser()->getId(),
                    'fullName' => $review->getUser()->getFullName(),
                ],
            ];
        }

        // Calcul de la note moyenne
        $averageRating = $this->entityManager->createQueryBuilder()
            ->select('AVG(r.rating) as average_rating')
            ->from(Review::class, 'r')
            ->where('r.product = :product')
            ->andWhere('r.status = :status')
            ->setParameter('product', $product)
            ->setParameter('status', 'approved')
            ->getQuery()
            ->getSingleScalarResult();

        return $this->json([
            'success' => true,
            'data' => [
                'average_rating' => (float) $averageRating,
                'total_reviews' => $pagination->getTotalItemCount(),
                'reviews' => $reviews,
                'pagination' => [
                    'current_page' => $pagination->getCurrentPageNumber(),
                    'items_per_page' => $pagination->getItemNumberPerPage(),
                    'total_items' => $pagination->getTotalItemCount(),
                    'total_pages' => ceil($pagination->getTotalItemCount() / $pagination->getItemNumberPerPage()),
                ],
            ],
        ]);
    }

    #[Route('/categories', name: 'api_products_categories', methods: ['GET'])]
    public function getCategories(): JsonResponse
    {
        $categories = $this->entityManager->getRepository(Category::class)->findBy([], ['name' => 'ASC']);
        
        $data = [];
        foreach ($categories as $category) {
            $data[] = [
                'id' => $category->getId(),
                'name' => $category->getName(),
                'slug' => $category->getSlug(),
                'description' => $category->getDescription(),
                'image' => $category->getImage(),
                'productCount' => $category->getProducts()->count(),
            ];
        }

        return $this->json([
            'success' => true,
            'data' => $data,
        ]);
    }

    private function serializeProduct(Product $product, bool $detailed = false): array
    {
        $data = [
            'id' => $product->getId(),
            'name' => $product->getName(),
            'slug' => $product->getSlug(),
            'description' => $product->getDescription(),
            'price' => $product->getPrice(),
            'originalPrice' => $product->getOriginalPrice(),
            'stock' => $product->getStock(),
            'sku' => $product->getSku(),
            'images' => [],
            'category' => $product->getCategory() ? [
                'id' => $product->getCategory()->getId(),
                'name' => $product->getCategory()->getName(),
                'slug' => $product->getCategory()->getSlug(),
            ] : null,
            'supplier' => $product->getSupplier() ? [
                'id' => $product->getSupplier()->getId(),
                'name' => $product->getSupplier()->getCompanyName(),
            ] : null,
            'rating' => $product->getAverageRating(),
            'reviewCount' => $product->getReviews()->count(),
            'createdAt' => $product->getCreatedAt()->format('Y-m-d H:i:s'),
            'updatedAt' => $product->getUpdatedAt() ? $product->getUpdatedAt()->format('Y-m-d H:i:s') : null,
        ];

        // Ajouter les images
        foreach ($product->getImages() as $image) {
            $data['images'][] = [
                'id' => $image->getId(),
                'url' => $image->getUrl(),
                'alt' => $image->getAltText(),
                'isMain' => $image->isMain(),
            ];
        }

        // Ajouter des détails supplémentaires si demandé
        if ($detailed) {
            $data['details'] = $product->getDetails();
            $data['specifications'] = $product->getSpecifications();
            $data['tags'] = $product->getTags();
            $data['isFeatured'] = $product->isFeatured();
            $data['isNewArrival'] = $product->isNewArrival();
            $data['isOnSale'] = $product->isOnSale();
        }

        return $data;
    }
}
