<?php

namespace App\Repository;

use App\Entity\Product;
use App\Entity\ProductVariant;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<ProductVariant>
 */
class ProductVariantRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, ProductVariant::class);
    }

    public function save(ProductVariant $entity, bool $flush = false): void
    {
        $this->getEntityManager()->persist($entity);

        if ($flush) {
            $this->getEntityManager()->flush();
        }
    }

    public function remove(ProductVariant $entity, bool $flush = false): void
    {
        $this->getEntityManager()->remove($entity);

        if ($flush) {
            $this->getEntityManager()->flush();
        }
    }

    public function findProductVariants(Product $product): array
    {
        return $this->createQueryBuilder('v')
            ->leftJoin('v.inventory', 'i')
            ->addSelect('i')
            ->where('v.product = :product')
            ->setParameter('product', $product)
            ->orderBy('v.position', 'ASC')
            ->getQuery()
            ->getResult();
    }

    public function findAvailableVariants(Product $product): array
    {
        return $this->createQueryBuilder('v')
            ->leftJoin('v.inventory', 'i')
            ->addSelect('i')
            ->where('v.product = :product')
            ->andWhere('v.isActive = :isActive')
            ->andWhere('i.quantity > 0 OR v.trackInventory = false')
            ->setParameter('product', $product)
            ->setParameter('isActive', true)
            ->orderBy('v.position', 'ASC')
            ->getQuery()
            ->getResult();
    }

    public function findVariantByOptions(Product $product, array $options): ?ProductVariant
    {
        $queryBuilder = $this->createQueryBuilder('v')
            ->where('v.product = :product')
            ->setParameter('product', $product);

        foreach ($options as $optionId => $optionValueId) {
            $paramName = 'option' . $optionId;
            $queryBuilder->andWhere(sprintf('JSON_CONTAINS(v.optionValues, :%s) = 1', $paramName))
                ->setParameter($paramName, json_encode([$optionId => $optionValueId]));
        }

        return $queryBuilder->getQuery()->getOneOrNullResult();
    }

    public function updateVariantInventory(ProductVariant $variant, int $quantityChange): void
    {
        $this->createQueryBuilder('v')
            ->update()
            ->set('v.quantity', 'v.quantity + :change')
            ->where('v = :variant')
            ->setParameter('change', $quantityChange)
            ->setParameter('variant', $variant)
            ->getQuery()
            ->execute();
    }

    public function findLowStockVariants(int $threshold = 10): array
    {
        return $this->createQueryBuilder('v')
            ->leftJoin('v.inventory', 'i')
            ->addSelect('i')
            ->leftJoin('v.product', 'p')
            ->addSelect('p')
            ->where('v.trackInventory = true')
            ->andWhere('i.quantity <= :threshold')
            ->andWhere('i.quantity > 0')
            ->setParameter('threshold', $threshold)
            ->orderBy('i.quantity', 'ASC')
            ->getQuery()
            ->getResult();
    }

    public function findOutOfStockVariants(): array
    {
        return $this->createQueryBuilder('v')
            ->leftJoin('v.inventory', 'i')
            ->addSelect('i')
            ->leftJoin('v.product', 'p')
            ->addSelect('p')
            ->where('v.trackInventory = true')
            ->andWhere('i.quantity <= 0')
            ->orderBy('p.name', 'ASC')
            ->getQuery()
            ->getResult();
    }

    public function getVariantSalesStats(ProductVariant $variant): array
    {
        $result = $this->createQueryBuilder('v')
            ->select([
                'SUM(oi.quantity) as total_sold',
                'SUM(oi.quantity * oi.unitPrice) as total_revenue',
                'COUNT(DISTINCT o.user) as unique_customers',
                'AVG(oi.unitPrice) as average_sale_price'
            ])
            ->leftJoin('App\Entity\OrderItem', 'oi', 'WITH', 'oi.productVariant = v.id')
            ->leftJoin('oi.order', 'o')
            ->where('v = :variant')
            ->andWhere('o.status = :status')
            ->setParameter('variant', $variant)
            ->setParameter('status', 'completed')
            ->getQuery()
            ->getOneOrNullResult();

        return [
            'total_sold' => (int) ($result['total_sold'] ?? 0),
            'total_revenue' => (float) ($result['total_revenue'] ?? 0),
            'unique_customers' => (int) ($result['unique_customers'] ?? 0),
            'average_sale_price' => (float) ($result['average_sale_price'] ?? 0),
        ];
    }
}
