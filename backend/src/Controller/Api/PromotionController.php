<?php

namespace App\Controller\Api;

use App\Entity\Promotion;
use App\Entity\Product;
use App\Entity\Category;
use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\Validator\Validator\ValidatorInterface;

#[Route('/api/promotions')]
class PromotionController extends AbstractController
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

    #[Route('', name: 'api_promotions_list', methods: ['GET'])]
    public function index(Request $request): JsonResponse
    {
        $page = $request->query->getInt('page', 1);
        $limit = $request->query->getInt('limit', 20);
        $type = $request->query->get('type');
        $status = $request->query->get('status');
        $isActive = $request->query->get('is_active');
        $productId = $request->query->get('product_id');
        $categoryId = $request->query->get('category_id');

        $queryBuilder = $this->entityManager->createQueryBuilder()
            ->select('p')
            ->from(Promotion::class, 'p')
            ->orderBy('p.startDate', 'DESC');

        // Filtres
        if ($type) {
            $queryBuilder->andWhere('p.type = :type')
                ->setParameter('type', $type);
        }

        if ($status) {
            $queryBuilder->andWhere('p.status = :status')
                ->setParameter('status', $status);
        }

        if ($isActive !== null) {
            $now = new \DateTimeImmutable();
            if ($isActive) {
                $queryBuilder->andWhere('p.startDate <= :now')
                    ->andWhere('(p.endDate IS NULL OR p.endDate >= :now)')
                    ->andWhere('p.status = :activeStatus')
                    ->setParameter('now', $now)
                    ->setParameter('activeStatus', 'active');
            } else {
                $queryBuilder->andWhere('p.startDate > :now OR (p.endDate IS NOT NULL AND p.endDate < :now) OR p.status != :activeStatus')
                    ->setParameter('now', $now)
                    ->setParameter('activeStatus', 'active');
            }
        }

        if ($productId) {
            $queryBuilder->join('p.products', 'prod')
                ->andWhere('prod.id = :productId')
                ->setParameter('productId', $productId);
        }

        if ($categoryId) {
            $queryBuilder->join('p.categories', 'cat')
                ->andWhere('cat.id = :categoryId')
                ->setParameter('categoryId', $categoryId);
        }

        // Pagination
        $total = (clone $queryBuilder)->select('COUNT(p.id)')->getQuery()->getSingleScalarResult();
        
        $promotions = $queryBuilder->setFirstResult(($page - 1) * $limit)
            ->setMaxResults($limit)
            ->getQuery()
            ->getResult();

        return $this->json([
            'success' => true,
            'data' => array_map([$this, 'serializePromotion'], $promotions),
            'meta' => [
                'total' => (int) $total,
                'page' => $page,
                'limit' => $limit,
                'pages' => ceil($total / $limit),
            ],
        ]);
    }

    #[Route('/{id}', name: 'api_promotions_show', methods: ['GET'])]
    public function show(Promotion $promotion): JsonResponse
    {
        return $this->json([
            'success' => true,
            'data' => $this->serializePromotion($promotion, true),
        ]);
    }

    #[Route('', name: 'api_promotions_create', methods: ['POST'])]
    public function create(Request $request): JsonResponse
    {
        $this->denyAccessUnlessGranted('ROLE_ADMIN');
        
        $data = json_decode($request->getContent(), true);
        
        $promotion = new Promotion();
        $this->updatePromotionFromData($promotion, $data);
        
        $errors = $this->validator->validate($promotion);
        if (count($errors) > 0) {
            return $this->json([
                'success' => false,
                'errors' => $this->formatValidationErrors($errors),
            ], 400);
        }
        
        $this->entityManager->persist($promotion);
        $this->entityManager->flush();
        
        // Appliquer la promotion aux produits concernés
        $this->applyPromotionToProducts($promotion);
        
        return $this->json([
            'success' => true,
            'data' => $this->serializePromotion($promotion, true),
        ], 201);
    }

    #[Route('/{id}', name: 'api_promotions_update', methods: ['PUT'])]
    public function update(Promotion $promotion, Request $request): JsonResponse
    {
        $this->denyAccessUnlessGranted('ROLE_ADMIN');
        
        $data = json_decode($request->getContent(), true);
        $this->updatePromotionFromData($promotion, $data);
        
        $errors = $this->validator->validate($promotion);
        if (count($errors) > 0) {
            return $this->json([
                'success' => false,
                'errors' => $this->formatValidationErrors($errors),
            ], 400);
        }
        
        $this->entityManager->flush();
        
        // Mettre à jour les produits concernés
        $this->applyPromotionToProducts($promotion);
        
        return $this->json([
            'success' => true,
            'data' => $this->serializePromotion($promotion, true),
        ]);
    }

    #[Route('/{id}/activate', name: 'api_promotions_activate', methods: ['POST'])]
    public function activate(Promotion $promotion): JsonResponse
    {
        $this->denyAccessUnlessGranted('ROLE_ADMIN');
        
        $promotion->setStatus('active');
        $this->entityManager->flush();
        
        // Appliquer la promotion aux produits concernés
        $this->applyPromotionToProducts($promotion);
        
        return $this->json([
            'success' => true,
            'message' => 'Promotion activée avec succès',
            'data' => $this->serializePromotion($promotion, true),
        ]);
    }

    #[Route('/{id}/deactivate', name: 'api_promotions_deactivate', methods: ['POST'])]
    public function deactivate(Promotion $promotion): JsonResponse
    {
        $this->denyAccessUnlessGranted('ROLE_ADMIN');
        
        $promotion->setStatus('inactive');
        $this->entityManager->flush();
        
        // Supprimer la promotion des produits concernés
        $this->removePromotionFromProducts($promotion);
        
        return $this->json([
            'success' => true,
            'message' => 'Promotion désactivée avec succès',
            'data' => $this->serializePromotion($promotion, true),
        ]);
    }

    #[Route('/{id}', name: 'api_promotions_delete', methods: ['DELETE'])]
    public function delete(Promotion $promotion): JsonResponse
    {
        $this->denyAccessUnlessGranted('ROLE_ADMIN');
        
        // Supprimer la promotion des produits concernés avant de la supprimer
        $this->removePromotionFromProducts($promotion);
        
        $this->entityManager->remove($promotion);
        $this->entityManager->flush();
        
        return $this->json([
            'success' => true,
            'message' => 'Promotion supprimée avec succès',
        ]);
    }

    private function updatePromotionFromData(Promotion $promotion, array $data): void
    {
        $mapping = [
            'name' => 'setName',
            'description' => 'setDescription',
            'type' => 'setType',
            'discountValue' => 'setDiscountValue',
            'discountType' => 'setDiscountType',
            'maxDiscount' => 'setMaxDiscount',
            'minOrderAmount' => 'setMinOrderAmount',
            'maxUsage' => 'setMaxUsage',
            'usageCount' => 'setUsageCount',
            'startDate' => 'setStartDate',
            'endDate' => 'setEndDate',
            'status' => 'setStatus',
            'isActive' => 'setIsActive',
            'applyTo' => 'setApplyTo',
            'customerGroups' => 'setCustomerGroups',
        ];

        foreach ($mapping as $key => $method) {
            if (array_key_exists($key, $data)) {
                $value = $data[$key];
                
                // Gestion spéciale pour les dates
                if (in_array($key, ['startDate', 'endDate']) && $value) {
                    $value = new \DateTimeImmutable($value);
                }
                
                $promotion->$method($value);
            }
        }

        // Gestion des produits
        if (isset($data['productIds']) && is_array($data['productIds'])) {
            $products = $this->entityManager->getRepository(Product::class)
                ->findBy(['id' => $data['productIds']]);
            
            $promotion->getProducts()->clear();
            foreach ($products as $product) {
                $promotion->addProduct($product);
            }
        }

        // Gestion des catégories
        if (isset($data['categoryIds']) && is_array($data['categoryIds'])) {
            $categories = $this->entityManager->getRepository(Category::class)
                ->findBy(['id' => $data['categoryIds']]);
            
            $promotion->getCategories()->clear();
            foreach ($categories as $category) {
                $promotion->addCategory($category);
            }
        }

        // Gestion des utilisateurs exclus
        if (isset($data['excludedUserIds']) && is_array($data['excludedUserIds'])) {
            $excludedUsers = $this->entityManager->getRepository(User::class)
                ->findBy(['id' => $data['excludedUserIds']]);
            
            $promotion->getExcludedUsers()->clear();
            foreach ($excludedUsers as $user) {
                $promotion->addExcludedUser($user);
            }
        }
    }

    private function applyPromotionToProducts(Promotion $promotion): void
    {
        if ($promotion->getStatus() !== 'active') {
            return;
        }

        $now = new \DateTimeImmutable();
        if (($promotion->getStartDate() && $promotion->getStartDate() > $now) || 
            ($promotion->getEndDate() && $promotion->getEndDate() < $now)) {
            return;
        }

        $productRepo = $this->entityManager->getRepository(Product::class);
        $products = [];

        // Récupérer les produits concernés par la promotion
        if ($promotion->getApplyTo() === 'specific_products' && $promotion->getProducts()->count() > 0) {
            $products = $promotion->getProducts()->toArray();
        } elseif ($promotion->getApplyTo() === 'categories' && $promotion->getCategories()->count() > 0) {
            $categoryIds = $promotion->getCategories()->map(fn($cat) => $cat->getId())->toArray();
            $products = $productRepo->createQueryBuilder('p')
                ->join('p.categories', 'c')
                ->where('c.id IN (:categoryIds)')
                ->setParameter('categoryIds', $categoryIds)
                ->getQuery()
                ->getResult();
        } else {
            // Tous les produits
            $products = $productRepo->findAll();
        }

        // Appliquer la promotion aux produits
        foreach ($products as $product) {
            $product->addPromotion($promotion);
            $this->updateProductPriceWithPromotion($product, $promotion);
        }

        $this->entityManager->flush();
    }

    private function removePromotionFromProducts(Promotion $promotion): void
    {
        $products = $promotion->getProducts();
        
        foreach ($products as $product) {
            $product->removePromotion($promotion);
            $this->updateProductPriceWithoutPromotion($product, $promotion);
        }
        
        $this->entityManager->flush();
    }

    private function updateProductPriceWithPromotion(Product $product, Promotion $promotion): void
    {
        $price = $product->getPrice();
        $discountValue = $promotion->getDiscountValue();
        $finalPrice = $price;
        
        if ($promotion->getDiscountType() === 'percentage') {
            $discount = $price * ($discountValue / 100);
            
            // Appliquer une réduction maximale si définie
            if ($promotion->getMaxDiscount() > 0 && $discount > $promotion->getMaxDiscount()) {
                $discount = $promotion->getMaxDiscount();
            }
            
            $finalPrice = $price - $discount;
        } else {
            $finalPrice = max(0, $price - $discountValue);
        }
        
        // Mettre à jour le prix promotionnel
        $product->setSalePrice($finalPrice);
        
        // Mettre à jour le statut de solde
        if ($finalPrice < $price) {
            $product->setOnSale(true);
        }
    }

    private function updateProductPriceWithoutPromotion(Product $product, Promotion $promotion): void
    {
        // Si le produit n'a plus de promotions actives, réinitialiser le prix
        $activePromotions = $product->getPromotions()->filter(
            fn($p) => $p->getStatus() === 'active' && 
                     $p->getStartDate() <= new \DateTimeImmutable() && 
                     ($p->getEndDate() === null || $p->getEndDate() >= new \DateTimeImmutable())
        );
        
        if ($activePromotions->isEmpty()) {
            $product->setSalePrice(null);
            $product->setOnSale(false);
        } else {
            // Réappliquer les autres promotions actives
            $this->updateProductPriceWithPromotion($product, $activePromotions->first());
        }
    }

    private function serializePromotion(Promotion $promotion, bool $detailed = false): array
    {
        $data = [
            'id' => $promotion->getId(),
            'name' => $promotion->getName(),
            'description' => $promotion->getDescription(),
            'type' => $promotion->getType(),
            'discountValue' => $promotion->getDiscountValue(),
            'discountType' => $promotion->getDiscountType(),
            'formattedDiscount' => $promotion->getDiscountType() === 'percentage' 
                ? $promotion->getDiscountValue() . '%' 
                : number_format($promotion->getDiscountValue(), 2, ',', ' ') . ' €',
            'maxDiscount' => $promotion->getMaxDiscount(),
            'minOrderAmount' => $promotion->getMinOrderAmount(),
            'maxUsage' => $promotion->getMaxUsage(),
            'usageCount' => $promotion->getUsageCount(),
            'startDate' => $promotion->getStartDate() ? $promotion->getStartDate()->format('Y-m-d\TH:i:sP') : null,
            'endDate' => $promotion->getEndDate() ? $promotion->getEndDate()->format('Y-m-d\TH:i:sP') : null,
            'status' => $promotion->getStatus(),
            'isActive' => $promotion->isActive(),
            'applyTo' => $promotion->getApplyTo(),
            'customerGroups' => $promotion->getCustomerGroups(),
            'createdAt' => $promotion->getCreatedAt() ? $promotion->getCreatedAt()->format('Y-m-d\TH:i:sP') : null,
            'updatedAt' => $promotion->getUpdatedAt() ? $promotion->getUpdatedAt()->format('Y-m-d\TH:i:sP') : null,
        ];

        if ($detailed) {
            $data['products'] = $promotion->getProducts()->map(fn($p) => [
                'id' => $p->getId(),
                'name' => $p->getName(),
                'sku' => $p->getSku(),
            ])->toArray();

            $data['categories'] = $promotion->getCategories()->map(fn($c) => [
                'id' => $c->getId(),
                'name' => $c->getName(),
                'slug' => $c->getSlug(),
            ])->toArray();

            $data['excludedUsers'] = $promotion->getExcludedUsers()->map(fn($u) => [
                'id' => $u->getId(),
                'email' => $u->getEmail(),
                'fullName' => $u->getFullName(),
            ])->toArray();
        }

        return $data;
    }

    private function formatValidationErrors($errors): array
    {
        $formattedErrors = [];
        foreach ($errors as $error) {
            $formattedErrors[$error->getPropertyPath()] = $error->getMessage();
        }
        return $formattedErrors;
    }
}
