<?php

namespace App\Repository;

use App\Entity\Inventory;
use App\Entity\ProductVariant;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Inventory>
 *
 * @method Inventory|null find($id, $lockMode = null, $lockVersion = null)
 * @method Inventory|null findOneBy(array $criteria, array $orderBy = null)
 * @method Inventory[]    findAll()
 * @method Inventory[]    findBy(array $criteria, array $orderBy = null, $limit = null, $offset = null)
 */
class InventoryRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Inventory::class);
    }

    public function save(Inventory $entity, bool $flush = false): void
    {
        $this->getEntityManager()->persist($entity);

        if ($flush) {
            $this->getEntityManager()->flush();
        }
    }

    public function remove(Inventory $entity, bool $flush = false): void
    {
        $this->getEntityManager()->remove($entity);

        if ($flush) {
            $this->getEntityManager()->flush();
        }
    }

    public function findInventoryForVariant(ProductVariant $variant): ?Inventory
    {
        return $this->createQueryBuilder('i')
            ->andWhere('i.variant = :variant')
            ->setParameter('variant', $variant)
            ->getQuery()
            ->getOneOrNullResult();
    }

    public function findLowStockItems(int $threshold = 10): array
    {
        return $this->createQueryBuilder('i')
            ->join('i.variant', 'v')
            ->andWhere('i.quantity <= :threshold')
            ->andWhere('i.quantity > 0') // Ne pas inclure les articles en rupture
            ->setParameter('threshold', $threshold)
            ->orderBy('i.quantity', 'ASC')
            ->getQuery()
            ->getResult();
    }

    public function findOutOfStockItems(): array
    {
        return $this->createQueryBuilder('i')
            ->join('i.variant', 'v')
            ->andWhere('i.quantity <= 0')
            ->orderBy('v.name', 'ASC')
            ->getQuery()
            ->getResult();
    }

    public function updateInventory(ProductVariant $variant, int $quantityChange, string $reason = 'adjustment'): void
    {
        $inventory = $this->findOneBy(['variant' => $variant]);
        
        if (!$inventory) {
            $inventory = new Inventory();
            $inventory->setVariant($variant);
            $inventory->setQuantity(0);
        }
        
        $newQuantity = $inventory->getQuantity() + $quantityChange;
        $inventory->setQuantity(max(0, $newQuantity));
        
        // Ajouter un historique de mouvement de stock
        $inventory->addHistory([
            'date' => (new \DateTimeImmutable())->format('Y-m-d H:i:s'),
            'quantity' => $quantityChange,
            'reason' => $reason,
            'new_quantity' => $inventory->getQuantity()
        ]);
        
        $this->save($inventory, true);
    }

    public function getTotalInventoryValue(): float
    {
        $result = $this->createQueryBuilder('i')
            ->select('SUM(i.quantity * v.price) as total')
            ->join('i.variant', 'v')
            ->getQuery()
            ->getSingleScalarResult();
            
        return $result ? (float)$result : 0.0;
    }
}
