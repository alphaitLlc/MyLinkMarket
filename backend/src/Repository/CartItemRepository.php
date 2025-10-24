<?php

namespace App\Repository;

use App\Entity\Cart;
use App\Entity\CartItem;
use App\Entity\ProductVariant;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<CartItem>
 */
class CartItemRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, CartItem::class);
    }

    public function save(CartItem $entity, bool $flush = false): void
    {
        $this->getEntityManager()->persist($entity);

        if ($flush) {
            $this->getEntityManager()->flush();
        }
    }

    public function remove(CartItem $entity, bool $flush = false): void
    {
        $this->getEntityManager()->remove($entity);

        if ($flush) {
            $this->getEntityManager()->flush();
        }
    }

    public function findCartItem(Cart $cart, ProductVariant $variant): ?CartItem
    {
        return $this->createQueryBuilder('ci')
            ->andWhere('ci.cart = :cart')
            ->andWhere('ci.productVariant = :variant')
            ->setParameter('cart', $cart)
            ->setParameter('variant', $variant)
            ->getQuery()
            ->getOneOrNullResult();
    }

    public function updateCartItemQuantity(Cart $cart, ProductVariant $variant, int $quantity): void
    {
        $this->createQueryBuilder('ci')
            ->update()
            ->set('ci.quantity', ':quantity')
            ->set('ci.updatedAt', ':now')
            ->where('ci.cart = :cart')
            ->andWhere('ci.productVariant = :variant')
            ->setParameter('quantity', $quantity)
            ->setParameter('now', new \DateTimeImmutable())
            ->setParameter('cart', $cart)
            ->setParameter('variant', $variant)
            ->getQuery()
            ->execute();
    }

    public function removeCartItem(Cart $cart, ProductVariant $variant): void
    {
        $this->createQueryBuilder('ci')
            ->delete()
            ->where('ci.cart = :cart')
            ->andWhere('ci.productVariant = :variant')
            ->setParameter('cart', $cart)
            ->setParameter('variant', $variant)
            ->getQuery()
            ->execute();
    }

    public function clearCart(Cart $cart): void
    {
        $this->createQueryBuilder('ci')
            ->delete()
            ->where('ci.cart = :cart')
            ->setParameter('cart', $cart)
            ->getQuery()
            ->execute();
    }

    public function getCartItemsWithDetails(Cart $cart): array
    {
        return $this->createQueryBuilder('ci')
            ->select('ci', 'v', 'p', 'i')
            ->leftJoin('ci.productVariant', 'v')
            ->leftJoin('v.product', 'p')
            ->leftJoin('p.images', 'i', 'WITH', 'i.isMain = :isMain')
            ->where('ci.cart = :cart')
            ->setParameter('cart', $cart)
            ->setParameter('isMain', true)
            ->getQuery()
            ->getResult();
    }

    public function findAbandonedCartItems(\DateTimeInterface $date): array
    {
        return $this->createQueryBuilder('ci')
            ->select('ci', 'c', 'v', 'p')
            ->join('ci.cart', 'c')
            ->join('ci.productVariant', 'v')
            ->join('v.product', 'p')
            ->where('c.updatedAt < :date')
            ->andWhere('c.isActive = :isActive')
            ->setParameter('date', $date)
            ->setParameter('isActive', true)
            ->getQuery()
            ->getResult();
    }
}
