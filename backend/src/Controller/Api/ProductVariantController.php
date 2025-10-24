<?php

namespace App\Controller\Api;

use App\Entity\Product;
use App\Entity\ProductVariant;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\Validator\Validator\ValidatorInterface;

#[Route('/api/products/{productId}/variants')]
class ProductVariantController extends AbstractController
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

    #[Route('', name: 'api_product_variants_list', methods: ['GET'])]
    public function listProductVariants(int $productId, Request $request): JsonResponse
    {
        $product = $this->entityManager->getRepository(Product::class)->find($productId);
        if (!$product) {
            return $this->json([
                'success' => false,
                'message' => 'Produit non trouvé',
            ], 404);
        }

        $variants = $product->getVariants();
        
        return $this->json([
            'success' => true,
            'data' => array_map([$this, 'serializeVariant'], $variants->toArray()),
        ]);
    }

    #[Route('/{id}', name: 'api_product_variants_show', methods: ['GET'])]
    public function showVariant(int $productId, int $id): JsonResponse
    {
        $variant = $this->entityManager->getRepository(ProductVariant::class)->findOneBy([
            'id' => $id,
            'product' => $productId,
        ]);

        if (!$variant) {
            return $this->json([
                'success' => false,
                'message' => 'Variante non trouvée',
            ], 404);
        }

        return $this->json([
            'success' => true,
            'data' => $this->serializeVariant($variant, true),
        ]);
    }

    #[Route('', name: 'api_product_variants_create', methods: ['POST'])]
    public function createVariant(int $productId, Request $request): JsonResponse
    {
        $product = $this->entityManager->getRepository(Product::class)->find($productId);
        if (!$product) {
            return $this->json([
                'success' => false,
                'message' => 'Produit non trouvé',
            ], 404);
        }

        $this->denyAccessUnlessGranted('EDIT', $product);
        
        $data = json_decode($request->getContent(), true);
        
        $variant = new ProductVariant();
        $variant->setProduct($product);
        $variant->setSku($data['sku'] ?? null);
        $variant->setName($data['name'] ?? '');
        $variant->setDescription($data['description'] ?? null);
        $variant->setPrice($data['price'] ?? $product->getPrice());
        $variant->setSalePrice($data['sale_price'] ?? $product->getSalePrice());
        $variant->setStock($data['stock'] ?? 0);
        $variant->setWeight($data['weight'] ?? $product->getWeight());
        $variant->setDimensions($data['dimensions'] ?? $product->getDimensions());
        $variant->setBarcode($data['barcode'] ?? null);
        $variant->setIsActive($data['is_active'] ?? true);
        $variant->setCreatedAt(new \DateTimeImmutable());
        $variant->setUpdatedAt(new \DateTimeImmutable());
        
        if (isset($data['attributes']) && is_array($data['attributes'])) {
            $variant->setAttributes($data['attributes']);
        }
        
        $errors = $this->validator->validate($variant);
        if (count($errors) > 0) {
            return $this->json([
                'success' => false,
                'errors' => $this->formatValidationErrors($errors),
            ], 400);
        }
        
        $this->entityManager->persist($variant);
        $this->entityManager->flush();
        
        return $this->json([
            'success' => true,
            'data' => $this->serializeVariant($variant, true),
        ], 201);
    }

    #[Route('/{id}', name: 'api_product_variants_update', methods: ['PUT'])]
    public function updateVariant(int $productId, int $id, Request $request): JsonResponse
    {
        $variant = $this->entityManager->getRepository(ProductVariant::class)->findOneBy([
            'id' => $id,
            'product' => $productId,
        ]);

        if (!$variant) {
            return $this->json([
                'success' => false,
                'message' => 'Variante non trouvée',
            ], 404);
        }

        $this->denyAccessUnlessGranted('EDIT', $variant->getProduct());
        
        $data = json_decode($request->getContent(), true);
        
        if (array_key_exists('sku', $data)) {
            $variant->setSku($data['sku']);
        }
        
        if (array_key_exists('name', $data)) {
            $variant->setName($data['name']);
        }
        
        if (array_key_exists('description', $data)) {
            $variant->setDescription($data['description']);
        }
        
        if (array_key_exists('price', $data)) {
            $variant->setPrice($data['price']);
        }
        
        if (array_key_exists('sale_price', $data)) {
            $variant->setSalePrice($data['sale_price']);
        }
        
        if (array_key_exists('stock', $data)) {
            $variant->setStock($data['stock']);
        }
        
        if (array_key_exists('weight', $data)) {
            $variant->setWeight($data['weight']);
        }
        
        if (array_key_exists('dimensions', $data)) {
            $variant->setDimensions($data['dimensions']);
        }
        
        if (array_key_exists('barcode', $data)) {
            $variant->setBarcode($data['barcode']);
        }
        
        if (array_key_exists('is_active', $data)) {
            $variant->setIsActive($data['is_active']);
        }
        
        if (array_key_exists('attributes', $data) && is_array($data['attributes'])) {
            $variant->setAttributes($data['attributes']);
        }
        
        $variant->setUpdatedAt(new \DateTimeImmutable());
        
        $errors = $this->validator->validate($variant);
        if (count($errors) > 0) {
            return $this->json([
                'success' => false,
                'errors' => $this->formatValidationErrors($errors),
            ], 400);
        }
        
        $this->entityManager->flush();
        
        return $this->json([
            'success' => true,
            'data' => $this->serializeVariant($variant, true),
        ]);
    }

    #[Route('/{id}', name: 'api_product_variants_delete', methods: ['DELETE'])]
    public function deleteVariant(int $productId, int $id): JsonResponse
    {
        $variant = $this->entityManager->getRepository(ProductVariant::class)->findOneBy([
            'id' => $id,
            'product' => $productId,
        ]);

        if (!$variant) {
            return $this->json([
                'success' => false,
                'message' => 'Variante non trouvée',
            ], 404);
        }

        $this->denyAccessUnlessGranted('EDIT', $variant->getProduct());
        
        // Vérifier si la variante est utilisée dans des commandes
        $orderItemsCount = $this->entityManager->createQueryBuilder()
            ->select('COUNT(oi.id)')
            ->from('App\Entity\OrderItem', 'oi')
            ->where('oi.variant = :variant')
            ->setParameter('variant', $variant)
            ->getQuery()
            ->getSingleScalarResult();
        
        if ($orderItemsCount > 0) {
            return $this->json([
                'success' => false,
                'message' => 'Impossible de supprimer une variante déjà utilisée dans des commandes',
            ], 400);
        }
        
        $this->entityManager->remove($variant);
        $this->entityManager->flush();
        
        return $this->json([
            'success' => true,
            'message' => 'Variante supprimée avec succès',
        ]);
    }

    #[Route('/{id}/stock', name: 'api_product_variants_update_stock', methods: ['PATCH'])]
    public function updateStock(int $productId, int $id, Request $request): JsonResponse
    {
        $variant = $this->entityManager->getRepository(ProductVariant::class)->findOneBy([
            'id' => $id,
            'product' => $productId,
        ]);

        if (!$variant) {
            return $this->json([
                'success' => false,
                'message' => 'Variante non trouvée',
            ], 404);
        }

        $this->denyAccessUnlessGranted('EDIT', $variant->getProduct());
        
        $data = json_decode($request->getContent(), true);
        
        if (!isset($data['quantity'])) {
            return $this->json([
                'success' => false,
                'message' => 'La quantité est requise',
            ], 400);
        }
        
        $quantity = (int) $data['quantity'];
        $action = $data['action'] ?? 'set'; // 'set', 'increment', 'decrement'
        
        switch ($action) {
            case 'increment':
                $variant->setStock($variant->getStock() + $quantity);
                break;
            case 'decrement':
                $variant->setStock(max(0, $variant->getStock() - $quantity));
                break;
            case 'set':
            default:
                $variant->setStock(max(0, $quantity));
                break;
        }
        
        $variant->setUpdatedAt(new \DateTimeImmutable());
        
        // Enregistrer l'historique des stocks si nécessaire
        if (isset($data['reason'])) {
            // Implémentez ici la logique d'historique des stocks si nécessaire
            // Exemple: $this->stockHistoryService->logStockUpdate($variant, $quantity, $action, $data['reason']);
        }
        
        $this->entityManager->flush();
        
        return $this->json([
            'success' => true,
            'data' => [
                'id' => $variant->getId(),
                'stock' => $variant->getStock(),
                'updated_at' => $variant->getUpdatedAt()->format('Y-m-d\TH:i:sP'),
            ],
        ]);
    }

    private function serializeVariant(ProductVariant $variant, bool $detailed = false): array
    {
        $data = [
            'id' => $variant->getId(),
            'sku' => $variant->getSku(),
            'name' => $variant->getName(),
            'price' => $variant->getPrice(),
            'sale_price' => $variant->getSalePrice(),
            'stock' => $variant->getStock(),
            'is_active' => $variant->isActive(),
            'barcode' => $variant->getBarcode(),
            'weight' => $variant->getWeight(),
            'dimensions' => $variant->getDimensions(),
            'attributes' => $variant->getAttributes(),
            'created_at' => $variant->getCreatedAt() ? $variant->getCreatedAt()->format('Y-m-d\TH:i:sP') : null,
            'updated_at' => $variant->getUpdatedAt() ? $variant->getUpdatedAt()->format('Y-m-d\TH:i:sP') : null,
        ];
        
        if ($detailed) {
            $data['description'] = $variant->getDescription();
            $data['product'] = [
                'id' => $variant->getProduct()->getId(),
                'name' => $variant->getProduct()->getName(),
                'slug' => $variant->getProduct()->getSlug(),
            ];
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
