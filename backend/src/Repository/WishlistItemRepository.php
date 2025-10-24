<?php

namespace App\Repository;

use App\Entity\ProductVariant;
use App\Entity\User;
use App\Entity\Wishlist;
use App\Entity\WishlistItem;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<WishlistItem>
 */
class WishlistItemRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, WishlistItem::class);
    }

    public function save(WishlistItem $entity, bool $flush = false): void
    {
        $this->getEntityManager()->persist($entity);

        if ($flush) {
            $this->getEntityManager()->flush();
        }
    }

    public function remove(WishlistItem $entity, bool $flush = false): void
    {
        $this->getEntityManager()->remove($entity);

        if ($flush) {
            $this->getEntityManager()->flush();
        }
    }

    public function findWishlistItems(
        Wishlist $wishlist,
        ?string $sortBy = 'addedAt',
        string $order = 'DESC',
        ?int $limit = null,
        ?int $offset = null
    ): array {
        $queryBuilder = $this->createQueryBuilder('wi')
            ->leftJoin('wi.productVariant', 'v')
            ->addSelect('v')
            ->leftJoin('v.product', 'p')
            ->addSelect('p')
            ->leftJoin('p.images', 'i', 'WITH', 'i.isMain = true')
            ->addSelect('i')
            ->where('wi.wishlist = :wishlist')
            ->setParameter('wishlist', $wishlist)
            ->orderBy('wi.' . $sortBy, $order);

        if ($limit !== null) {
            $queryBuilder->setMaxResults($limit);
        }

        if ($offset !== null) {
            $queryBuilder->setFirstResult($offset);
        }

        return $queryBuilder->getQuery()->getResult();
    }

    public function findWishlistItem(Wishlist $wishlist, ProductVariant $productVariant): ?WishlistItem
    {
        return $this->createQueryBuilder('wi')
            ->where('wi.wishlist = :wishlist')
            ->andWhere('wi.productVariant = :productVariant')
            ->setParameter('wishlist', $wishlist)
            ->setParameter('productVariant', $productVariant)
            ->getQuery()
            ->getOneOrNullResult();
    }

    public function addItemToWishlist(
        Wishlist $wishlist,
        ProductVariant $productVariant,
        ?string $comment = null,
        ?int $priority = null,
        ?int $quantity = 1
    ): WishlistItem {
        $wishlistItem = $this->findWishlistItem($wishlist, $productVariant);

        if (!$wishlistItem) {
            $wishlistItem = new WishlistItem();
            $wishlistItem->setWishlist($wishlist);
            $wishlistItem->setProductVariant($productVariant);
            $wishlistItem->setAddedAt(new \DateTimeImmutable());
        }

        if ($comment !== null) {
            $wishlistItem->setComment($comment);
        }

        if ($priority !== null) {
            $wishlistItem->setPriority($priority);
        }

        if ($quantity !== null) {
            $wishlistItem->setQuantity($quantity);
        }

        $this->getEntityManager()->persist($wishlistItem);
        $this->getEntityManager()->flush();

        return $wishlistItem;
    }

    public function removeItemFromWishlist(Wishlist $wishlist, ProductVariant $productVariant): bool
    {
        $wishlistItem = $this->findWishlistItem($wishlist, $productVariant);

        if ($wishlistItem) {
            $this->getEntityManager()->remove($wishlistItem);
            $this->getEntityManager()->flush();
            return true;
        }

        return false;
    }

    public function moveItemToWishlist(
        WishlistItem $item,
        Wishlist $targetWishlist,
        bool $removeFromSource = true
    ): WishlistItem {
        $existingItem = $this->findWishlistItem($targetWishlist, $item->getProductVariant());

        if ($existingItem) {
            // Mettre à jour la quantité si l'article existe déjà dans la wishlist cible
            $existingItem->setQuantity($existingItem->getQuantity() + $item->getQuantity());
            
            if ($removeFromSource) {
                $this->getEntityManager()->remove($item);
            }
            
            $this->getEntityManager()->flush();
            return $existingItem;
        }

        // Créer un nouvel article dans la wishlist cible
        $newItem = clone $item;
        $newItem->setWishlist($targetWishlist);
        $newItem->setAddedAt(new \DateTimeImmutable());
        
        if ($removeFromSource) {
            $this->getEntityManager()->remove($item);
        }
        
        $this->getEntityManager()->persist($newItem);
        $this->getEntityManager()->flush();
        
        return $newItem;
    }

    public function copyItemToWishlist(WishlistItem $item, Wishlist $targetWishlist): WishlistItem
    {
        $newItem = clone $item;
        $newItem->setWishlist($targetWishlist);
        $newItem->setAddedAt(new \DateTimeImmutable());
        
        $this->getEntityManager()->persist($newItem);
        $this->getEntityManager()->flush();
        
        return $newItem;
    }

    public function findUserItemsInWishlists(User $user, array $productVariantIds): array
    {
        if (empty($productVariantIds)) {
            return [];
        }

        return $this->createQueryBuilder('wi')
            ->select('IDENTITY(wi.productVariant) as product_variant_id', 'COUNT(wi.id) as in_wishlists')
            ->join('wi.wishlist', 'w')
            ->where('w.user = :user')
            ->andWhere('wi.productVariant IN (:productVariantIds)')
            ->setParameter('user', $user)
            ->setParameter('productVariantIds', $productVariantIds)
            ->groupBy('wi.productVariant')
            ->getQuery()
            ->getResult();
    }

    public function getWishlistItemCounts(array $wishlistIds): array
    {
        if (empty($wishlistIds)) {
            return [];
        }

        $results = $this->createQueryBuilder('wi')
            ->select('IDENTITY(wi.wishlist) as wishlist_id', 'COUNT(wi.id) as item_count')
            ->where('wi.wishlist IN (:wishlistIds)')
            ->setParameter('wishlistIds', $wishlistIds)
            ->groupBy('wi.wishlist')
            ->getQuery()
            ->getResult();

        $counts = [];
        foreach ($results as $result) {
            $counts[$result['wishlist_id']] = (int) $result['item_count'];
        }

        return $counts;
    }

    public function findPopularItems(int $limit = 10): array
    {
        return $this->createQueryBuilder('wi')
            ->select([
                'p.id as product_id',
                'p.name as product_name',
                'p.slug as product_slug',
                'i.path as image_path',
                'COUNT(DISTINCT w.user) as user_count',
                'MIN(v.price) as min_price',
                'MAX(v.price) as max_price',
                'COUNT(DISTINCT w.id) as wishlist_count'
            ])
            ->join('wi.wishlist', 'w')
            ->join('wi.productVariant', 'v')
            ->join('v.product', 'p')
            ->leftJoin('p.images', 'i', 'WITH', 'i.isMain = true')
            ->where('w.isPublic = true')
            ->groupBy('p.id')
            ->orderBy('wishlist_count', 'DESC')
            ->addOrderBy('user_count', 'DESC')
            ->setMaxResults($limit)
            ->getQuery()
            ->getResult();
    }

    public function findRecentlyAddedItems(User $user, int $limit = 5): array
    {
        return $this->createQueryBuilder('wi')
            ->select('wi', 'v', 'p', 'i')
            ->join('wi.wishlist', 'w')
            ->join('wi.productVariant', 'v')
            ->join('v.product', 'p')
            ->leftJoin('p.images', 'i', 'WITH', 'i.isMain = true')
            ->where('w.user = :user')
            ->orderBy('wi.addedAt', 'DESC')
            ->setParameter('user', $user)
            ->setMaxResults($limit)
            ->getQuery()
            ->getResult();
    }
}
