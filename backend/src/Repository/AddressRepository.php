<?php

namespace App\Repository;

use App\Entity\Address;
use App\Entity\User;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Address>
 */
class AddressRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Address::class);
    }

    public function save(Address $entity, bool $flush = false): void
    {
        $this->getEntityManager()->persist($entity);

        if ($flush) {
            $this->getEntityManager()->flush();
        }
    }

    public function remove(Address $entity, bool $flush = false): void
    {
        $this->getEntityManager()->remove($entity);

        if ($flush) {
            $this->getEntityManager()->flush();
        }
    }

    public function findUserAddresses(User $user, bool $onlyDefault = false): array
    {
        $queryBuilder = $this->createQueryBuilder('a')
            ->andWhere('a.user = :user')
            ->setParameter('user', $user);

        if ($onlyDefault) {
            $queryBuilder->andWhere('a.isDefault = :isDefault')
                ->setParameter('isDefault', true);
        }

        return $queryBuilder->orderBy('a.isDefault', 'DESC')
            ->addOrderBy('a.type', 'ASC')
            ->getQuery()
            ->getResult();
    }

    public function findUserAddressesByType(User $user, string $type): array
    {
        return $this->createQueryBuilder('a')
            ->andWhere('a.user = :user')
            ->andWhere('a.type = :type')
            ->setParameter('user', $user)
            ->setParameter('type', $type)
            ->orderBy('a.isDefault', 'DESC')
            ->getQuery()
            ->getResult();
    }

    public function setDefaultAddress(Address $address): void
    {
        // Désactiver l'ancienne adresse par défaut du même type
        $this->createQueryBuilder('a')
            ->update()
            ->set('a.isDefault', 'false')
            ->where('a.user = :user')
            ->andWhere('a.type = :type')
            ->andWhere('a.id != :currentId')
            ->setParameter('user', $address->getUser())
            ->setParameter('type', $address->getType())
            ->setParameter('currentId', $address->getId())
            ->getQuery()
            ->execute();

        // Définir la nouvelle adresse par défaut
        $address->setIsDefault(true);
        $this->getEntityManager()->flush();
    }

    public function getAddressesCountByCountry(): array
    {
        return $this->createQueryBuilder('a')
            ->select('a.country, COUNT(a.id) as count')
            ->groupBy('a.country')
            ->orderBy('count', 'DESC')
            ->getQuery()
            ->getResult();
    }
}
