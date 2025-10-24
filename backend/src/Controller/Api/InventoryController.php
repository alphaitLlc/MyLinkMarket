<?php

namespace App\Controller\Api;

use App\Entity\Inventory;
use App\Entity\Product;
use App\Entity\ProductVariant;
use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\Validator\Validator\ValidatorInterface;

#[Route('/api/inventory')]
class InventoryController extends AbstractController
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

    #[Route('', name: 'api_inventory_list', methods: ['GET'])]
    public function index(Request $request): JsonResponse
    {
        $this->denyAccessUnlessGranted('ROLE_ADMIN');
        
        $page = $request->query->getInt('page', 1);
        $limit = $request->query->getInt('limit', 20);
        $productId = $request->query->get('product_id');
        $variantId = $request->query->get('variant_id');
        $type = $request->query->get('type');
        $lowStock = $request->query->getBoolean('low_stock', false);

        $queryBuilder = $this->entityManager->createQueryBuilder()
            ->select('i')
            ->from(Inventory::class, 'i')
            ->leftJoin('i.product', 'p')
            ->leftJoin('i.variant', 'v')
            ->orderBy('i.createdAt', 'DESC');

        if ($productId) {
            $queryBuilder->andWhere('i.product = :productId')
                ->setParameter('productId', $productId);
        }

        if ($variantId) {
            $queryBuilder->andWhere('i.variant = :variantId')
                ->setParameter('variantId', $variantId);
        }

        if ($type) {
            $queryBuilder->andWhere('i.type = :type')
                ->setParameter('type', $type);
        }

        if ($lowStock) {
            $queryBuilder->andWhere('i.quantity <= i.lowStockThreshold OR i.lowStockThreshold IS NOT NULL AND i.quantity <= i.lowStockThreshold');
        }

        $total = (clone $queryBuilder)->select('COUNT(i.id)')->getQuery()->getSingleScalarResult();
        
        $inventoryItems = $queryBuilder->setFirstResult(($page - 1) * $limit)
            ->setMaxResults($limit)
            ->getQuery()
            ->getResult();

        // Calculer les statistiques globales
        $stats = $this->getInventoryStats();

        return $this->json([
            'success' => true,
            'data' => array_map([$this, 'serializeInventoryItem'], $inventoryItems),
            'stats' => $stats,
            'meta' => [
                'total' => (int) $total,
                'page' => $page,
                'limit' => $limit,
                'pages' => ceil($total / $limit),
            ],
        ]);
    }

    #[Route('/products/{id}/stock', name: 'api_inventory_product_stock', methods: ['GET'])]
    public function getProductStock(Product $product): JsonResponse
    {
        $this->denyAccessUnlessGranted('ROLE_ADMIN');

        $inventoryItems = $this->entityManager->getRepository(Inventory::class)
            ->findBy(['product' => $product], ['createdAt' => 'DESC']);

        $variants = [];
        if ($product->hasVariants()) {
            foreach ($product->getVariants() as $variant) {
                $variantStock = $this->calculateVariantStock($variant);
                $variants[] = [
                    'id' => $variant->getId(),
                    'name' => $variant->getName(),
                    'sku' => $variant->getSku(),
                    'stock' => $variantStock['available'],
                    'reserved' => $variantStock['reserved'],
                    'available' => $variantStock['available'] - $variantStock['reserved'],
                    'lowStock' => $variantStock['lowStock'],
                ];
            }
        }

        $totalStock = $this->calculateProductStock($product);

        return $this->json([
            'success' => true,
            'data' => [
                'product' => [
                    'id' => $product->getId(),
                    'name' => $product->getName(),
                    'sku' => $product->getSku(),
                    'stock' => $totalStock['available'],
                    'reserved' => $totalStock['reserved'],
                    'available' => $totalStock['available'] - $totalStock['reserved'],
                    'lowStock' => $totalStock['lowStock'],
                    'manageStock' => $product->getManageStock(),
                    'stockStatus' => $product->getStockStatus(),
                ],
                'variants' => $variants,
                'history' => array_map([$this, 'serializeInventoryItem'], $inventoryItems),
            ],
        ]);
    }

    #[Route('/adjust', name: 'api_inventory_adjust', methods: ['POST'])]
    public function adjustStock(Request $request): JsonResponse
    {
        $this->denyAccessUnlessGranted('ROLE_ADMIN');
        
        $data = json_decode($request->getContent(), true);
        
        $productId = $data['product_id'] ?? null;
        $variantId = $data['variant_id'] ?? null;
        $quantity = $data['quantity'] ?? 0;
        $type = $data['type'] ?? 'adjustment';
        $notes = $data['notes'] ?? '';
        
        if (!$productId) {
            return $this->json([
                'success' => false,
                'message' => 'Product ID is required',
            ], 400);
        }
        
        $product = $this->entityManager->getRepository(Product::class)->find($productId);
        if (!$product) {
            return $this->json([
                'success' => false,
                'message' => 'Product not found',
            ], 404);
        }
        
        $variant = null;
        if ($variantId) {
            $variant = $this->entityManager->getRepository(ProductVariant::class)->find($variantId);
            if (!$variant) {
                return $this->json([
                    'success' => false,
                    'message' => 'Variant not found',
                ], 404);
            }
        }
        
        // Vérifier si l'ajustement est possible
        $currentStock = $variant ? $this->calculateVariantStock($variant) : $this->calculateProductStock($product);
        $newQuantity = $currentStock['available'] + $quantity;
        
        if ($newQuantity < 0) {
            return $this->json([
                'success' => false,
                'message' => 'Insufficient stock for this adjustment',
            ], 400);
        }
        
        // Créer l'entrée d'inventaire
        $inventory = new Inventory();
        $inventory->setProduct($product);
        $inventory->setVariant($variant);
        $inventory->setType($type);
        $inventory->setQuantity($quantity);
        $inventory->setNotes($notes);
        $inventory->setCreatedAt(new \DateTimeImmutable());
        
        $errors = $this->validator->validate($inventory);
        if (count($errors) > 0) {
            return $this->json([
                'success' => false,
                'errors' => $this->formatValidationErrors($errors),
            ], 400);
        }
        
        $this->entityManager->persist($inventory);
        
        // Mettre à jour le stock du produit/variante
        if ($variant) {
            $variant->setStock($newQuantity);
            
            // Mettre à jour le statut de stock de la variante
            $this->updateVariantStockStatus($variant, $newQuantity);
        } else {
            $product->setStock($newQuantity);
            
            // Mettre à jour le statut de stock du produit
            $this->updateProductStockStatus($product, $newQuantity);
        }
        
        $this->entityManager->flush();
        
        return $this->json([
            'success' => true,
            'message' => 'Stock adjusted successfully',
            'data' => $this->serializeInventoryItem($inventory),
        ]);
    }
    
    private function calculateProductStock(Product $product): array
    {
        if (!$product->getManageStock()) {
            return [
                'available' => 0,
                'reserved' => 0,
                'lowStock' => false,
            ];
        }
        
        // Si le produit a des variantes, calculer le stock total des variantes
        if ($product->hasVariants()) {
            $totalStock = 0;
            $totalReserved = 0;
            $lowStock = false;
            
            foreach ($product->getVariants() as $variant) {
                $variantStock = $this->calculateVariantStock($variant);
                $totalStock += $variantStock['available'];
                $totalReserved += $variantStock['reserved'];
                
                if ($variantStock['lowStock']) {
                    $lowStock = true;
                }
            }
            
            return [
                'available' => $totalStock,
                'reserved' => $totalReserved,
                'lowStock' => $lowStock,
            ];
        }
        
        // Pour un produit sans variantes
        $reserved = $this->calculateReservedStock($product);
        $available = $product->getStock();
        $lowStockThreshold = $product->getLowStockThreshold() ?? 5; // Valeur par défaut
        
        return [
            'available' => $available,
            'reserved' => $reserved,
            'lowStock' => $available <= $lowStockThreshold,
        ];
    }
    
    private function calculateVariantStock(ProductVariant $variant): array
    {
        $reserved = $this->calculateReservedStock(null, $variant);
        $available = $variant->getStock();
        $lowStockThreshold = $variant->getLowStockThreshold() ?? $variant->getProduct()->getLowStockThreshold() ?? 5;
        
        return [
            'available' => $available,
            'reserved' => $reserved,
            'lowStock' => $available <= $lowStockThreshold,
        ];
    }
    
    private function calculateReservedStock(?Product $product = null, ?ProductVariant $variant = null): int
    {
        // Implémentez la logique pour calculer la quantité réservée
        // Par exemple, en vérifiant les paniers actifs ou les commandes en attente
        // Ceci est un exemple simplifié
        return 0;
    }
    
    private function updateProductStockStatus(Product $product, int $newQuantity): void
    {
        if (!$product->getManageStock()) {
            $product->setStockStatus('on_demand');
            return;
        }
        
        $lowStockThreshold = $product->getLowStockThreshold() ?? 5;
        
        if ($newQuantity <= 0) {
            $product->setStockStatus('out_of_stock');
        } elseif ($newQuantity <= $lowStockThreshold) {
            $product->setStockStatus('low_stock');
        } else {
            $product->setStockStatus('in_stock');
        }
    }
    
    private function updateVariantStockStatus(ProductVariant $variant, int $newQuantity): void
    {
        $product = $variant->getProduct();
        $lowStockThreshold = $variant->getLowStockThreshold() ?? $product->getLowStockThreshold() ?? 5;
        
        if ($newQuantity <= 0) {
            $variant->setStockStatus('out_of_stock');
        } elseif ($newQuantity <= $lowStockThreshold) {
            $variant->setStockStatus('low_stock');
        } else {
            $variant->setStockStatus('in_stock');
        }
        
        // Mettre à jour le statut du produit parent si nécessaire
        $this->updateProductStockStatus($product, $this->calculateProductStock($product)['available']);
    }
    
    private function getInventoryStats(): array
    {
        $stats = [];
        
        // Nombre total de produits en stock
        $stats['totalProducts'] = (int) $this->entityManager->createQueryBuilder()
            ->select('COUNT(p.id)')
            ->from(Product::class, 'p')
            ->where('p.manageStock = true')
            ->getQuery()
            ->getSingleScalarResult();
            
        // Nombre total de produits en rupture de stock
        $stats['outOfStockProducts'] = (int) $this->entityManager->createQueryBuilder()
            ->select('COUNT(p.id)')
            ->from(Product::class, 'p')
            ->where('p.manageStock = true')
            ->andWhere('p.stock <= 0')
            ->getQuery()
            ->getSingleScalarResult();
            
        // Nombre total de produits en stock faible
        $stats['lowStockProducts'] = (int) $this->entityManager->createQueryBuilder()
            ->select('COUNT(p.id)')
            ->from(Product::class, 'p')
            ->where('p.manageStock = true')
            ->andWhere('p.stock > 0')
            ->andWhere('p.stock <= COALESCE(p.lowStockThreshold, 5)')
            ->getQuery()
            ->getSingleScalarResult();
            
        // Valeur totale du stock (coût moyen * quantité)
        $stats['totalStockValue'] = (float) $this->entityManager->createQueryBuilder()
            ->select('COALESCE(SUM(p.costPrice * p.stock), 0)')
            ->from(Product::class, 'p')
            ->where('p.manageStock = true')
            ->getQuery()
            ->getSingleScalarResult();
            
        // Statistiques par type d'ajustement
        $adjustmentTypes = $this->entityManager->createQueryBuilder()
            ->select('i.type, COUNT(i.id) as count, SUM(i.quantity) as total')
            ->from(Inventory::class, 'i')
            ->groupBy('i.type')
            ->getQuery()
            ->getResult();
            
        $stats['adjustmentTypes'] = [];
        foreach ($adjustmentTypes as $type) {
            $stats['adjustmentTypes'][$type['type']] = [
                'count' => (int) $type['count'],
                'total' => (int) $type['total'],
            ];
        }
        
        return $stats;
    }
    
    private function serializeInventoryItem(Inventory $inventory): array
    {
        $data = [
            'id' => $inventory->getId(),
            'type' => $inventory->getType(),
            'quantity' => $inventory->getQuantity(),
            'notes' => $inventory->getNotes(),
            'createdAt' => $inventory->getCreatedAt() ? $inventory->getCreatedAt()->format('Y-m-d\TH:i:sP') : null,
            'product' => [
                'id' => $inventory->getProduct()->getId(),
                'name' => $inventory->getProduct()->getName(),
                'sku' => $inventory->getProduct()->getSku(),
            ],
        ];
        
        if ($inventory->getVariant()) {
            $data['variant'] = [
                'id' => $inventory->getVariant()->getId(),
                'name' => $inventory->getVariant()->getName(),
                'sku' => $inventory->getVariant()->getSku(),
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
