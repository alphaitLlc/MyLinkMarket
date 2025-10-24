<?php

namespace App\Service;

use App\Repository\ProductRepository;
use App\Entity\Product;
use Doctrine\ORM\EntityManagerInterface;

class ProductService
{
    public function __construct(
        private ProductRepository $productRepository,
        private EntityManagerInterface $entityManager
    ) {
    }

    /**
     * Recherche de produits avec filtres
     */
    public function searchProducts(array $filters = []): array
    {
        return $this->productRepository->searchProducts($filters);
    }

    /**
     * Compte le nombre de produits avec filtres
     */
    public function countProducts(array $filters = []): int
    {
        return $this->productRepository->countProducts($filters);
    }

    /**
     * Trouve un produit par ID et incrémente les vues
     */
    public function findProductById(int $id, bool $incrementViews = true): ?Product
    {
        $product = $this->productRepository->find($id);
        
        if ($product && $incrementViews) {
            $this->productRepository->incrementViewCount($id);
        }
        
        return $product;
    }

    /**
     * Produits les plus populaires
     */
    public function getMostViewed(int $limit = 10): array
    {
        return $this->productRepository->findMostViewed($limit);
    }

    /**
     * Produits les mieux notés
     */
    public function getTopRated(int $limit = 10, float $minRating = 4.0): array
    {
        return $this->productRepository->findTopRated($limit, $minRating);
    }

    /**
     * Nouveaux produits
     */
    public function getNewProducts(int $limit = 10): array
    {
        return $this->productRepository->findNewProducts($limit);
    }

    /**
     * Produits en promotion
     */
    public function getProductsOnSale(int $limit = 20): array
    {
        return $this->productRepository->findOnSale($limit);
    }

    /**
     * Produits d'un fournisseur
     */
    public function getProductsBySupplier(int $supplierId, array $options = []): array
    {
        return $this->productRepository->findBySupplier($supplierId, $options);
    }

    /**
     * Produits similaires
     */
    public function getSimilarProducts(Product $product, int $limit = 5): array
    {
        return $this->productRepository->findSimilarProducts($product, $limit);
    }

    /**
     * Catégories avec nombre de produits
     */
    public function getCategoriesWithCount(): array
    {
        return $this->productRepository->getCategoriesWithCount();
    }

    /**
     * Produits avec stock faible
     */
    public function getLowStockProducts(int $threshold = 10): array
    {
        return $this->productRepository->findLowStock($threshold);
    }

    /**
     * Statistiques des produits
     */
    public function getProductStats(): array
    {
        return $this->productRepository->getProductStats();
    }

    /**
     * Recherche de produits pour l'API (avec pagination et métadonnées)
     */
    public function searchProductsForApi(array $filters = []): array
    {
        // Paramètres de pagination
        $page = max(1, $filters['page'] ?? 1);
        $limit = min(100, max(1, $filters['limit'] ?? 20));
        $offset = ($page - 1) * $limit;
        
        // Ajouter pagination aux filtres
        $searchFilters = array_merge($filters, [
            'limit' => $limit,
            'offset' => $offset
        ]);
        
        // Récupérer les produits et le total
        $products = $this->searchProducts($searchFilters);
        $total = $this->countProducts($filters);
        $totalPages = ceil($total / $limit);
        
        return [
            'products' => $products,
            'pagination' => [
                'page' => $page,
                'limit' => $limit,
                'total' => $total,
                'totalPages' => $totalPages,
                'hasNext' => $page < $totalPages,
                'hasPrev' => $page > 1
            ]
        ];
    }
}
