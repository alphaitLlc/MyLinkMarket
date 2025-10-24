<?php

namespace App\Controller\Api;

use App\Entity\Coupon;
use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\Validator\Validator\ValidatorInterface;

#[Route('/api/coupons')]
class CouponController extends AbstractController
{
    private EntityManagerInterface $entityManager;
    private Security $security;
    private ValidatorInterface $validator;

    public function __construct(
        EntityManagerInterface $entityManager,
        Security $security,
        ValidatorInterface $validator
    ) {
        $this->entityManager = $entityManager;
        $this->security = $security;
        $this->validator = $validator;
    }

    #[Route('', name: 'api_coupons_list', methods: ['GET'])]
    public function index(Request $request): JsonResponse
    {
        $user = $this->security->getUser();
        $page = $request->query->getInt('page', 1);
        $limit = $request->query->getInt('limit', 10);
        $isActive = $request->query->get('isActive');
        $code = $request->query->get('code');

        $queryBuilder = $this->entityManager->createQueryBuilder()
            ->select('c')
            ->from(Coupon::class, 'c');

        // Seul l'admin peut voir tous les coupons
        if (!$this->isGranted('ROLE_ADMIN')) {
            $queryBuilder->where('c.user IS NULL OR c.user = :user')
                ->setParameter('user', $user);
        }

        if ($isActive !== null) {
            $now = new \DateTimeImmutable();
            if ($isActive) {
                $queryBuilder->andWhere('(c.validFrom IS NULL OR c.validFrom <= :now)')
                    ->andWhere('(c.validUntil IS NULL OR c.validUntil >= :now)')
                    ->andWhere('(c.usageLimit IS NULL OR c.usageCount < c.usageLimit)');
            } else {
                $queryBuilder->andWhere('(c.validFrom IS NOT NULL AND c.validFrom > :now) OR ' .
                                      '(c.validUntil IS NOT NULL AND c.validUntil < :now) OR ' .
                                      '(c.usageLimit IS NOT NULL AND c.usageCount >= c.usageLimit)');
            }
            $queryBuilder->setParameter('now', $now);
        }

        if ($code) {
            $queryBuilder->andWhere('c.code = :code')
                ->setParameter('code', $code);
        }

        $total = (clone $queryBuilder)->select('COUNT(c.id)')->getQuery()->getSingleScalarResult();
        
        $coupons = $queryBuilder->setFirstResult(($page - 1) * $limit)
            ->setMaxResults($limit)
            ->orderBy('c.createdAt', 'DESC')
            ->getQuery()
            ->getResult();

        return $this->json([
            'success' => true,
            'data' => array_map([$this, 'serializeCoupon'], $coupons),
            'meta' => [
                'total' => (int) $total,
                'page' => $page,
                'limit' => $limit,
                'pages' => ceil($total / $limit),
            ],
        ]);
    }

    #[Route('/validate', name: 'api_coupons_validate', methods: ['POST'])]
    public function validate(Request $request): JsonResponse
    {
        $data = json_decode($request->getContent(), true);
        $code = $data['code'] ?? null;
        $amount = $data['amount'] ?? null;
        $productIds = $data['productIds'] ?? [];
        $userId = $data['userId'] ?? null;

        if (!$code) {
            return $this->json([
                'success' => false,
                'message' => 'Code coupon requis',
            ], 400);
        }

        $coupon = $this->entityManager->getRepository(Coupon::class)
            ->findOneBy(['code' => $code]);

        if (!$coupon) {
            return $this->json([
                'success' => false,
                'message' => 'Code coupon invalide',
            ], 404);
        }

        // Vérifier l'utilisateur
        if ($coupon->getUser() && $coupon->getUser()->getId() !== $userId) {
            return $this->json([
                'success' => false,
                'message' => 'Ce code ne vous est pas attribué',
            ], 403);
        }

        // Vérifier la date de validité
        $now = new \DateTimeImmutable();
        if (($coupon->getValidFrom() && $coupon->getValidFrom() > $now) || 
            ($coupon->getValidUntil() && $coupon->getValidUntil() < $now)) {
            return $this->json([
                'success' => false,
                'message' => 'Ce code n\'est plus valide',
            ], 400);
        }

        // Vérifier la limite d'utilisation
        if ($coupon->getUsageLimit() && $coupon->getUsageCount() >= $coupon->getUsageLimit()) {
            return $this->json([
                'success' => false,
                'message' => 'Ce code a atteint sa limite d\'utilisation',
            ], 400);
        }

        // Vérifier le montant minimum si spécifié
        if ($coupon->getMinimumAmount() && $amount < $coupon->getMinimumAmount()) {
            return $this->json([
                'success' => false,
                'message' => sprintf('Le montant minimum pour ce code est de %s €', $coupon->getMinimumAmount()),
            ], 400);
        }

        // Vérifier les produits éligibles si spécifiés
        if (!empty($coupon->getEligibleProducts()) && !empty($productIds)) {
            $eligibleProductIds = array_map(function($product) {
                return $product->getId();
            }, $coupon->getEligibleProducts()->toArray());

            $validProduct = false;
            foreach ($productIds as $productId) {
                if (in_array($productId, $eligibleProductIds)) {
                    $validProduct = true;
                    break;
                }
            }

            if (!$validProduct) {
                return $this->json([
                    'success' => false,
                    'message' => 'Ce code ne peut pas être appliqué à ces produits',
                ], 400);
            }
        }

        // Calculer la réduction
        $discount = 0;
        if ($coupon->getDiscountType() === 'percentage') {
            $discount = $amount * ($coupon->getDiscountValue() / 100);
            if ($coupon->getMaximumDiscount() && $discount > $coupon->getMaximumDiscount()) {
                $discount = $coupon->getMaximumDiscount();
            }
        } else {
            $discount = $coupon->getDiscountValue();
        }

        // Ne pas dépasser le montant total
        $discount = min($discount, $amount);

        return $this->json([
            'success' => true,
            'data' => [
                'code' => $coupon->getCode(),
                'discount' => $discount,
                'discountType' => $coupon->getDiscountType(),
                'discountValue' => $coupon->getDiscountValue(),
                'formattedDiscount' => $coupon->getDiscountType() === 'percentage' 
                    ? $coupon->getDiscountValue() . '%' 
                    : number_format($coupon->getDiscountValue(), 2, ',', ' ') . ' €',
                'description' => $coupon->getDescription(),
            ],
        ]);
    }

    #[Route('', name: 'api_coupons_create', methods: ['POST'])]
    public function create(Request $request): JsonResponse
    {
        $this->denyAccessUnlessGranted('ROLE_ADMIN');
        
        $data = json_decode($request->getContent(), true);
        
        $coupon = new Coupon();
        $this->updateCouponFromData($coupon, $data);
        
        $errors = $this->validator->validate($coupon);
        if (count($errors) > 0) {
            return $this->json([
                'success' => false,
                'errors' => $this->formatValidationErrors($errors),
            ], 400);
        }

        $this->entityManager->persist($coupon);
        $this->entityManager->flush();

        return $this->json([
            'success' => true,
            'data' => $this->serializeCoupon($coupon),
        ], 201);
    }

    #[Route('/{id}', name: 'api_coupons_update', methods: ['PUT'])]
    public function update(Coupon $coupon, Request $request): JsonResponse
    {
        $this->denyAccessUnlessGranted('EDIT', $coupon);
        
        $data = json_decode($request->getContent(), true);
        $this->updateCouponFromData($coupon, $data);
        
        $errors = $this->validator->validate($coupon);
        if (count($errors) > 0) {
            return $this->json([
                'success' => false,
                'errors' => $this->formatValidationErrors($errors),
            ], 400);
        }

        $this->entityManager->flush();

        return $this->json([
            'success' => true,
            'data' => $this->serializeCoupon($coupon),
        ]);
    }

    #[Route('/{id}', name: 'api_coupons_delete', methods: ['DELETE'])]
    public function delete(Coupon $coupon): JsonResponse
    {
        $this->denyAccessUnlessGranted('DELETE', $coupon);

        $this->entityManager->remove($coupon);
        $this->entityManager->flush();

        return $this->json([
            'success' => true,
            'message' => 'Coupon supprimé avec succès',
        ]);
    }

    private function updateCouponFromData(Coupon $coupon, array $data): void
    {
        $mapping = [
            'code' => 'setCode',
            'description' => 'setDescription',
            'discountType' => 'setDiscountType',
            'discountValue' => 'setDiscountValue',
            'minimumAmount' => 'setMinimumAmount',
            'maximumDiscount' => 'setMaximumDiscount',
            'usageLimit' => 'setUsageLimit',
            'usageCount' => 'setUsageCount',
            'validFrom' => 'setValidFrom',
            'validUntil' => 'setValidUntil',
            'isActive' => 'setIsActive',
        ];

        foreach ($mapping as $key => $method) {
            if (array_key_exists($key, $data)) {
                $value = $data[$key];
                
                // Gestion spéciale pour les dates
                if (in_array($key, ['validFrom', 'validUntil']) && $value) {
                    $value = new \DateTimeImmutable($value);
                }
                
                $coupon->$method($value);
            }
        }

        // Gestion des produits éligibles
        if (isset($data['eligibleProductIds']) && is_array($data['eligibleProductIds'])) {
            $eligibleProducts = $this->entityManager->getRepository('App\Entity\Product')
                ->findBy(['id' => $data['eligibleProductIds']]);
            
            $coupon->clearEligibleProducts();
            foreach ($eligibleProducts as $product) {
                $coupon->addEligibleProduct($product);
            }
        }
    }

    private function serializeCoupon(Coupon $coupon): array
    {
        $eligibleProducts = [];
        foreach ($coupon->getEligibleProducts() as $product) {
            $eligibleProducts[] = [
                'id' => $product->getId(),
                'name' => $product->getName(),
            ];
        }

        return [
            'id' => $coupon->getId(),
            'code' => $coupon->getCode(),
            'description' => $coupon->getDescription(),
            'discountType' => $coupon->getDiscountType(),
            'discountValue' => $coupon->getDiscountValue(),
            'formattedDiscount' => $coupon->getDiscountType() === 'percentage' 
                ? $coupon->getDiscountValue() . '%' 
                : number_format($coupon->getDiscountValue(), 2, ',', ' ') . ' €',
            'minimumAmount' => $coupon->getMinimumAmount(),
            'maximumDiscount' => $coupon->getMaximumDiscount(),
            'usageLimit' => $coupon->getUsageLimit(),
            'usageCount' => $coupon->getUsageCount(),
            'validFrom' => $coupon->getValidFrom() ? $coupon->getValidFrom()->format('Y-m-d\TH:i:sP') : null,
            'validUntil' => $coupon->getValidUntil() ? $coupon->getValidUntil()->format('Y-m-d\TH:i:sP') : null,
            'isActive' => $coupon->getIsActive(),
            'eligibleProducts' => $eligibleProducts,
            'createdAt' => $coupon->getCreatedAt() ? $coupon->getCreatedAt()->format('Y-m-d\TH:i:sP') : null,
            'updatedAt' => $coupon->getUpdatedAt() ? $coupon->getUpdatedAt()->format('Y-m-d\TH:i:sP') : null,
        ];
    }

    private function formatValidationErrors($errors): array
    {
        $formattedErrors = [];
        foreach ($errors as $error) {
            $formattedErrors[$error->getPropertyPath()] = $error->getMessage();
        }
        return $formattedErrors;
    }
}
