<?php

namespace App\Repository;

use App\Entity\User;
use App\Entity\Wishlist;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Wishlist>
 */
class WishlistRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Wishlist::class);
    }

    public function save(Wishlist $entity, bool $flush = false): void
    {
        $this->getEntityManager()->persist($entity);

        if ($flush) {
            $this->getEntityManager()->flush();
        }
    }

    public function remove(Wishlist $entity, bool $flush = false): void
    {
        $this->getEntityManager()->remove($entity);

        if ($flush) {
            $this->getEntityManager()->flush();
        }
    }

    public function findUserWishlists(
        User $user,
        ?bool $isDefault = null,
        ?bool $isPublic = null,
        ?string $sortBy = 'updatedAt',
        string $order = 'DESC'
    ): array {
        $queryBuilder = $this->createQueryBuilder('w')
            ->leftJoin('w.items', 'i')
            ->addSelect('COUNT(i.id) as items_count')
            ->where('w.user = :user')
            ->setParameter('user', $user)
            ->groupBy('w.id')
            ->orderBy('w.' . $sortBy, $order);

        if ($isDefault !== null) {
            $queryBuilder->andWhere('w.isDefault = :isDefault')
                ->setParameter('isDefault', $isDefault);
        }

        if ($isPublic !== null) {
            $queryBuilder->andWhere('w.isPublic = :isPublic')
                ->setParameter('isPublic', $isPublic);
        }

        return $queryBuilder->getQuery()->getResult();
    }

    public function findOrCreateDefaultWishlist(User $user): Wishlist
    {
        $wishlist = $this->findOneBy([
            'user' => $user,
            'isDefault' => true
        ]);

        if (!$wishlist) {
            $wishlist = new Wishlist();
            $wishlist->setUser($user);
            $wishlist->setName('My Wishlist');
            $wishlist->setIsDefault(true);
            $wishlist->setIsPublic(false);
            
            $this->getEntityManager()->persist($wishlist);
            $this->getEntityManager()->flush();
        }

        return $wishlist;
    }

    public function findPublicWishlists(
        ?string $search = null,
        ?string $sortBy = 'updatedAt',
        string $order = 'DESC',
        ?int $limit = 12,
        ?int $offset = 0
    ): array {
        $queryBuilder = $this->createQueryBuilder('w')
            ->leftJoin('w.user', 'u')
            ->addSelect('u')
            ->leftJoin('w.items', 'i')
            ->addSelect('COUNT(i.id) as items_count')
            ->where('w.isPublic = true')
            ->groupBy('w.id')
            ->orderBy('w.' . $sortBy, $order);

        if ($search) {
            $queryBuilder->andWhere('w.name LIKE :search')
                ->setParameter('search', '%' . $search . '%');
        }

        if ($limit !== null) {
            $queryBuilder->setMaxResults($limit);
        }

        if ($offset !== null) {
            $queryBuilder->setFirstResult($offset);
        }

        return $queryBuilder->getQuery()->getResult();
    }

    public function findWishlistWithItems(int $id, ?User $user = null): ?Wishlist
    {
        $queryBuilder = $this->createQueryBuilder('w')
            ->leftJoin('w.items', 'i')
            ->addSelect('i')
            ->leftJoin('i.productVariant', 'v')
            ->addSelect('v')
            ->leftJoin('v.product', 'p')
            ->addSelect('p')
            ->leftJoin('p.images', 'img', 'WITH', 'img.isMain = true')
            ->addSelect('img')
            ->where('w.id = :id')
            ->setParameter('id', $id);

        if ($user) {
            $queryBuilder->andWhere('w.user = :user OR w.isPublic = true')
                ->setParameter('user', $user);
        } else {
            $queryBuilder->andWhere('w.isPublic = true');
        }

        return $queryBuilder->getQuery()->getOneOrNullResult();
    }

    public function getWishlistStats(Wishlist $wishlist): array
    {
        $result = $this->createQueryBuilder('w')
            ->select([
                'COUNT(DISTINCT i.id) as total_items',
                'SUM(CASE WHEN i.price IS NOT NULL THEN i.price ELSE 0 END) as total_value',
                'MIN(i.price) as min_price',
                'MAX(i.price) as max_price',
                'AVG(i.price) as avg_price',
                'COUNT(DISTINCT p.category) as categories_count'
            ])
            ->leftJoin('w.items', 'i')
            ->leftJoin('i.productVariant', 'v')
            ->leftJoin('v.product', 'p')
            ->where('w = :wishlist')
            ->setParameter('wishlist', $wishlist)
            ->getQuery()
            ->getOneOrNullResult();

        return [
            'total_items' => (int) ($result['total_items'] ?? 0),
            'total_value' => (float) ($result['total_value'] ?? 0),
            'min_price' => $result['min_price'] !== null ? (float) $result['min_price'] : null,
            'max_price' => $result['max_price'] !== null ? (float) $result['max_price'] : null,
            'avg_price' => $result['avg_price'] !== null ? round((float) $result['avg_price'], 2) : null,
            'categories_count' => (int) ($result['categories_count'] ?? 0),
        ];
    }

    public function findWishlistsContainingProductVariant(int $productVariantId, ?int $limit = 5): array
    {
        return $this->createQueryBuilder('w')
            ->select('w', 'u', 'COUNT(DISTINCT i2.id) as items_count')
            ->leftJoin('w.user', 'u')
            ->leftJoin('w.items', 'i')
            ->leftJoin('w.items', 'i2')
            ->where('i.productVariant = :productVariantId')
            ->andWhere('w.isPublic = true')
            ->groupBy('w.id')
            ->orderBy('w.updatedAt', 'DESC')
            ->setParameter('productVariantId', $productVariantId)
            ->setMaxResults($limit)
            ->getQuery()
            ->getResult();
    }

    public function findWishlistsWithLowestPrices(int $limit = 5): array
    {
        return $this->createQueryBuilder('w')
            ->select('w', 'u', 'MIN(i.price) as min_price', 'COUNT(DISTINCT i2.id) as items_count')
            ->leftJoin('w.user', 'u')
            ->leftJoin('w.items', 'i')
            ->leftJoin('w.items', 'i2')
            ->where('w.isPublic = true')
            ->andWhere('i.price IS NOT NULL')
            ->groupBy('w.id')
            ->orderBy('min_price', 'ASC')
            ->setMaxResults($limit)
            ->getQuery()
            ->getResult();
    }

    public function findWishlistsWithMostItems(int $limit = 5): array
    {
        return $this->createQueryBuilder('w')
            ->select('w', 'u', 'COUNT(DISTINCT i.id) as items_count')
            ->leftJoin('w.user', 'u')
            ->leftJoin('w.items', 'i')
            ->where('w.isPublic = true')
            ->groupBy('w.id')
            ->orderBy('items_count', 'DESC')
            ->setMaxResults($limit)
            ->getQuery()
            ->getResult();
    }
}
