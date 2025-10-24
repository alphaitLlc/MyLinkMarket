<?php

namespace App\Repository;

use App\Entity\Cart;
use App\Entity\User;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Cart>
 */
class CartRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Cart::class);
    }

    public function save(Cart $entity, bool $flush = false): void
    {
        $this->getEntityManager()->persist($entity);

        if ($flush) {
            $this->getEntityManager()->flush();
        }
    }

    public function remove(Cart $entity, bool $flush = false): void
    {
        $this->getEntityManager()->remove($entity);

        if ($flush) {
            $this->getEntityManager()->flush();
        }
    }

    public function findUserCart(User $user): ?Cart
    {
        return $this->createQueryBuilder('c')
            ->leftJoin('c.items', 'i')
            ->addSelect('i')
            ->leftJoin('i.productVariant', 'v')
            ->addSelect('v')
            ->leftJoin('v.product', 'p')
            ->addSelect('p')
            ->andWhere('c.user = :user')
            ->andWhere('c.isActive = :isActive')
            ->setParameter('user', $user)
            ->setParameter('isActive', true)
            ->getQuery()
            ->getOneOrNullResult();
    }

    public function findOrCreateUserCart(User $user): Cart
    {
        $cart = $this->findUserCart($user);

        if (!$cart) {
            $cart = new Cart();
            $cart->setUser($user);
            $cart->setIsActive(true);
            $cart->setCreatedAt(new \DateTimeImmutable());
            
            $this->getEntityManager()->persist($cart);
            $this->getEntityManager()->flush();
        }

        return $cart;
    }

    public function findExpiredCarts(\DateTimeInterface $expirationDate): array
    {
        return $this->createQueryBuilder('c')
            ->andWhere('c.updatedAt < :expirationDate')
            ->andWhere('c.isActive = :isActive')
            ->setParameter('expirationDate', $expirationDate)
            ->setParameter('isActive', true)
            ->getQuery()
            ->getResult();
    }

    public function calculateCartTotal(Cart $cart): array
    {
        $result = $this->createQueryBuilder('c')
            ->select([
                'SUM(i.quantity * i.price) as subtotal',
                'COUNT(i.id) as items_count',
                'SUM(i.quantity) as products_count'
            ])
            ->leftJoin('c.items', 'i')
            ->where('c = :cart')
            ->andWhere('c.isActive = :isActive')
            ->setParameter('cart', $cart)
            ->setParameter('isActive', true)
            ->getQuery()
            ->getSingleResult();

        return [
            'subtotal' => (float) ($result['subtotal'] ?? 0),
            'items_count' => (int) ($result['items_count'] ?? 0),
            'products_count' => (int) ($result['products_count'] ?? 0),
        ];
    }

    public function mergeCarts(Cart $sourceCart, Cart $targetCart): void
    {
        // Logique de fusion des paniers
        foreach ($sourceCart->getItems() as $item) {
            $existingItem = $targetCart->findItemByVariant($item->getProductVariant());
            
            if ($existingItem) {
                $existingItem->setQuantity($existingItem->getQuantity() + $item->getQuantity());
            } else {
                $targetCart->addItem($item);
                $item->setCart($targetCart);
            }
        }

        $this->getEntityManager()->remove($sourceCart);
        $this->getEntityManager()->flush();
    }
}
