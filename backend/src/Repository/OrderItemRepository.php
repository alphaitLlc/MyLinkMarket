<?php

namespace App\Repository;

use App\Entity\Order;
use App\Entity\OrderItem;
use App\Entity\ProductVariant;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<OrderItem>
 */
class OrderItemRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, OrderItem::class);
    }

    public function save(OrderItem $entity, bool $flush = false): void
    {
        $this->getEntityManager()->persist($entity);

        if ($flush) {
            $this->getEntityManager()->flush();
        }
    }

    public function remove(OrderItem $entity, bool $flush = false): void
    {
        $this->getEntityManager()->remove($entity);

        if ($flush) {
            $this->getEntityManager()->flush();
        }
    }

    public function findOrderItems(Order $order): array
    {
        return $this->createQueryBuilder('oi')
            ->select('oi', 'v', 'p', 'i')
            ->leftJoin('oi.productVariant', 'v')
            ->leftJoin('v.product', 'p')
            ->leftJoin('p.images', 'i', 'WITH', 'i.isMain = :isMain')
            ->where('oi.order = :order')
            ->setParameter('order', $order)
            ->setParameter('isMain', true)
            ->getQuery()
            ->getResult();
    }

    public function findBestSellingProducts(
        ?\DateTimeInterface $startDate = null,
        ?\DateTimeInterface $endDate = null,
        int $limit = 10
    ): array {
        $queryBuilder = $this->createQueryBuilder('oi')
            ->select([
                'p.id',
                'p.name',
                'SUM(oi.quantity) as total_quantity',
                'SUM(oi.quantity * oi.unitPrice) as total_revenue',
                'COUNT(DISTINCT o.user) as unique_customers',
                'p.sku',
                'i.path as image_path'
            ])
            ->join('oi.order', 'o')
            ->join('oi.productVariant', 'v')
            ->join('v.product', 'p')
            ->leftJoin('p.images', 'i', 'WITH', 'i.isMain = :isMain')
            ->where('o.status = :status')
            ->groupBy('p.id')
            ->orderBy('total_quantity', 'DESC')
            ->setParameter('status', 'completed')
            ->setParameter('isMain', true)
            ->setMaxResults($limit);

        if ($startDate) {
            $queryBuilder->andWhere('o.createdAt >= :startDate')
                ->setParameter('startDate', $startDate);
        }

        if ($endDate) {
            $queryBuilder->andWhere('o.createdAt <= :endDate')
                ->setParameter('endDate', $endDate);
        }

        return $queryBuilder->getQuery()->getResult();
    }

    public function getProductSalesStats(ProductVariant $variant): array
    {
        $result = $this->createQueryBuilder('oi')
            ->select([
                'SUM(oi.quantity) as total_quantity',
                'SUM(oi.quantity * oi.unitPrice) as total_revenue',
                'COUNT(DISTINCT o.user) as unique_customers',
                'AVG(oi.unitPrice) as average_sale_price'
            ])
            ->join('oi.order', 'o')
            ->where('oi.productVariant = :variant')
            ->andWhere('o.status = :status')
            ->setParameter('variant', $variant)
            ->setParameter('status', 'completed')
            ->getQuery()
            ->getOneOrNullResult();

        return [
            'total_quantity' => (int) ($result['total_quantity'] ?? 0),
            'total_revenue' => (float) ($result['total_revenue'] ?? 0),
            'unique_customers' => (int) ($result['unique_customers'] ?? 0),
            'average_sale_price' => (float) ($result['average_sale_price'] ?? 0),
        ];
    }

    public function findItemsForRefund(Order $order): array
    {
        return $this->createQueryBuilder('oi')
            ->select('oi', 'v', 'p')
            ->leftJoin('oi.productVariant', 'v')
            ->leftJoin('v.product', 'p')
            ->where('oi.order = :order')
            ->andWhere('oi.quantityRefunded < oi.quantity')
            ->setParameter('order', $order)
            ->getQuery()
            ->getResult();
    }

    public function updateRefundedQuantities(array $refundData): void
    {
        $entityManager = $this->getEntityManager();
        
        foreach ($refundData as $itemId => $quantity) {
            $this->createQueryBuilder('oi')
                ->update()
                ->set('oi.quantityRefunded', 'oi.quantityRefunded + :quantity')
                ->where('oi.id = :id')
                ->setParameter('quantity', $quantity)
                ->setParameter('id', $itemId)
                ->getQuery()
                ->execute();
        }
    }
}
