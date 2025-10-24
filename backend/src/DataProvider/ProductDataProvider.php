<?php

namespace App\DataProvider;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProviderInterface;
use App\Entity\Product;
use Doctrine\ORM\EntityManagerInterface;

final class ProductDataProvider implements ProviderInterface
{
    public function __construct(private EntityManagerInterface $entityManager) {}

    public function provide(Operation $operation, array $uriVariables = [], array $context = []): array
    {
        $queryBuilder = $this->entityManager->createQueryBuilder()
            ->select('p')
            ->from(Product::class, 'p')
            ->where('p.status = :status')
            ->setParameter('status', Product::STATUS_ACTIVE);

        return $queryBuilder->getQuery()->getResult();
    }
}
