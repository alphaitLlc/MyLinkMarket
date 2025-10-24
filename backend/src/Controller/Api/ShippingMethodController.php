<?php

namespace App\Controller\Api;

use App\Entity\ShippingMethod;
use App\Entity\Zone;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\Validator\Validator\ValidatorInterface;

#[Route('/api/shipping-methods')]
class ShippingMethodController extends AbstractController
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

    #[Route('', name: 'api_shipping_methods_list', methods: ['GET'])]
    public function listShippingMethods(Request $request): JsonResponse
    {
        $isAdmin = $this->isGranted('ROLE_ADMIN');
        $isActive = $request->query->get('is_active');
        $zoneId = $request->query->get('zone_id');
        $type = $request->query->get('type');
        
        $queryBuilder = $this->entityManager->createQueryBuilder()
            ->select('sm')
            ->from(ShippingMethod::class, 'sm')
            ->orderBy('sm.position', 'ASC');
        
        // Les utilisateurs non administrateurs ne voient que les méthodes actives
        if (!$isAdmin) {
            $queryBuilder->andWhere('sm.isActive = :isActive')
                ->setParameter('isActive', true);
        } elseif ($isActive !== null) {
            $queryBuilder->andWhere('sm.isActive = :isActive')
                ->setParameter('isActive', filter_var($isActive, FILTER_VALIDATE_BOOLEAN));
        }
        
        if ($zoneId) {
            $zone = $this->entityManager->getRepository(Zone::class)->find($zoneId);
            if ($zone) {
                $queryBuilder->andWhere(':zone MEMBER OF sm.zones')
                    ->setParameter('zone', $zone);
            }
        }
        
        if ($type) {
            $queryBuilder->andWhere('sm.type = :type')
                ->setParameter('type', $type);
        }
        
        $shippingMethods = $queryBuilder->getQuery()->getResult();
        
        return $this->json([
            'success' => true,
            'data' => array_map([$this, 'serializeShippingMethod'], $shippingMethods),
        ]);
    }

    #[Route('/{id}', name: 'api_shipping_methods_show', methods: ['GET'])]
    public function showShippingMethod(ShippingMethod $shippingMethod): JsonResponse
    {
        // Vérifier si l'utilisateur est autorisé à voir cette méthode d'expédition
        if (!$shippingMethod->isActive() && !$this->isGranted('ROLE_ADMIN')) {
            throw $this->createAccessDeniedException('Cette méthode d\'expédition n\'est pas disponible.');
        }
        
        return $this->json([
            'success' => true,
            'data' => $this->serializeShippingMethod($shippingMethod, true),
        ]);
    }

    #[Route('', name: 'api_shipping_methods_create', methods: ['POST'])]
    public function createShippingMethod(Request $request): JsonResponse
    {
        $this->denyAccessUnlessGranted('ROLE_ADMIN');
        
        $data = json_decode($request->getContent(), true);
        
        $shippingMethod = new ShippingMethod();
        $shippingMethod->setName($data['name']);
        $shippingMethod->setCode($data['code'] ?? $this->generateCode($data['name']));
        $shippingMethod->setDescription($data['description'] ?? null);
        $shippingMethod->setType($data['type'] ?? 'flat_rate');
        $shippingMethod->setConfiguration($data['configuration'] ?? []);
        $shippingMethod->setIsActive($data['is_active'] ?? true);
        $shippingMethod->setPosition($data['position'] ?? 0);
        $shippingMethod->setCreatedAt(new \DateTimeImmutable());
        $shippingMethod->setUpdatedAt(new \DateTimeImmutable());
        
        // Gérer les zones d'expédition
        if (isset($data['zone_ids']) && is_array($data['zone_ids'])) {
            foreach ($data['zone_ids'] as $zoneId) {
                $zone = $this->entityManager->getRepository(Zone::class)->find($zoneId);
                if ($zone) {
                    $shippingMethod->addZone($zone);
                }
            }
        }
        
        $errors = $this->validator->validate($shippingMethod);
        if (count($errors) > 0) {
            return $this->json([
                'success' => false,
                'errors' => $this->formatValidationErrors($errors),
            ], 400);
        }
        
        $this->entityManager->persist($shippingMethod);
        $this->entityManager->flush();
        
        return $this->json([
            'success' => true,
            'data' => $this->serializeShippingMethod($shippingMethod, true),
        ], 201);
    }

    #[Route('/{id}', name: 'api_shipping_methods_update', methods: ['PUT'])]
    public function updateShippingMethod(ShippingMethod $shippingMethod, Request $request): JsonResponse
    {
        $this->denyAccessUnlessGranted('ROLE_ADMIN');
        
        $data = json_decode($request->getContent(), true);
        
        if (isset($data['name'])) {
            $shippingMethod->setName($data['name']);
        }
        
        if (isset($data['code'])) {
            $shippingMethod->setCode($data['code']);
        }
        
        if (array_key_exists('description', $data)) {
            $shippingMethod->setDescription($data['description']);
        }
        
        if (isset($data['type'])) {
            $shippingMethod->setType($data['type']);
        }
        
        if (isset($data['configuration']) && is_array($data['configuration'])) {
            $shippingMethod->setConfiguration($data['configuration']);
        }
        
        if (array_key_exists('is_active', $data)) {
            $shippingMethod->setIsActive($data['is_active']);
        }
        
        if (isset($data['position'])) {
            $shippingMethod->setPosition($data['position']);
        }
        
        // Mettre à jour les zones d'expédition si fournies
        if (isset($data['zone_ids']) && is_array($data['zone_ids'])) {
            // Supprimer toutes les zones actuelles
            foreach ($shippingMethod->getZones() as $zone) {
                $shippingMethod->removeZone($zone);
            }
            
            // Ajouter les nouvelles zones
            foreach ($data['zone_ids'] as $zoneId) {
                $zone = $this->entityManager->getRepository(Zone::class)->find($zoneId);
                if ($zone) {
                    $shippingMethod->addZone($zone);
                }
            }
        }
        
        $shippingMethod->setUpdatedAt(new \DateTimeImmutable());
        
        $errors = $this->validator->validate($shippingMethod);
        if (count($errors) > 0) {
            return $this->json([
                'success' => false,
                'errors' => $this->formatValidationErrors($errors),
            ], 400);
        }
        
        $this->entityManager->flush();
        
        return $this->json([
            'success' => true,
            'data' => $this->serializeShippingMethod($shippingMethod, true),
        ]);
    }

    #[Route('/{id}', name: 'api_shipping_methods_delete', methods: ['DELETE'])]
    public function deleteShippingMethod(ShippingMethod $shippingMethod): JsonResponse
    {
        $this->denyAccessUnlessGranted('ROLE_ADMIN');
        
        // Vérifier si la méthode d'expédition est utilisée dans des commandes
        $orderCount = $this->entityManager->createQueryBuilder()
            ->select('COUNT(o.id)')
            ->from('App\Entity\Order', 'o')
            ->where('o.shippingMethod = :method')
            ->setParameter('method', $shippingMethod)
            ->getQuery()
            ->getSingleScalarResult();
        
        if ($orderCount > 0) {
            return $this->json([
                'success' => false,
                'message' => 'Impossible de supprimer cette méthode d\'expédition car elle est utilisée dans des commandes',
            ], 400);
        }
        
        $this->entityManager->remove($shippingMethod);
        $this->entityManager->flush();
        
        return $this->json([
            'success' => true,
            'message' => 'Méthode d\'expédition supprimée avec succès',
        ]);
    }

    #[Route('/{id}/calculate', name: 'api_shipping_methods_calculate', methods: ['POST'])]
    public function calculateShipping(ShippingMethod $shippingMethod, Request $request): JsonResponse
    {
        $data = json_decode($request->getContent(), true);
        
        // Vérifier si la méthode est active
        if (!$shippingMethod->isActive()) {
            return $this->json([
                'success' => false,
                'message' => 'Cette méthode d\'expédition n\'est pas disponible',
            ], 400);
        }
        
        $cart = $data['cart'] ?? [];
        $shippingAddress = $data['shipping_address'] ?? [];
        
        // Calculer le coût d'expédition en fonction du type de méthode
        $shippingCost = $this->calculateShippingCost($shippingMethod, $cart, $shippingAddress);
        
        if ($shippingCost === null) {
            return $this->json([
                'success' => false,
                'message' => 'Impossible de calculer les frais d\'expédition pour cette destination',
            ], 400);
        }
        
        return $this->json([
            'success' => true,
            'data' => [
                'id' => $shippingMethod->getId(),
                'name' => $shippingMethod->getName(),
                'description' => $shippingMethod->getDescription(),
                'cost' => $shippingCost,
                'formatted_cost' => number_format($shippingCost, 2, ',', ' ') . ' €',
                'delivery_time' => $shippingMethod->getConfiguration()['delivery_time'] ?? null,
            ],
        ]);
    }
    
    private function calculateShippingCost(ShippingMethod $method, array $cart, array $shippingAddress): ?float
    {
        $config = $method->getConfiguration();
        $type = $method->getType();
        
        switch ($type) {
            case 'flat_rate':
                return $config['price'] ?? 0;
                
            case 'free_shipping':
                $minAmount = $config['minimum_amount'] ?? 0;
                $cartTotal = array_reduce($cart, function($total, $item) {
                    return $total + ($item['price'] * $item['quantity']);
                }, 0);
                
                return $cartTotal >= $minAmount ? 0 : null;
                
            case 'weight_based':
                $totalWeight = array_reduce($cart, function($total, $item) {
                    return $total + ($item['weight'] * $item['quantity']);
                }, 0);
                
                $rates = $config['rates'] ?? [];
                
                foreach ($rates as $rate) {
                    if ($totalWeight >= $rate['min_weight'] && 
                        (is_null($rate['max_weight']) || $totalWeight <= $rate['max_weight'])) {
                        return $rate['price'];
                    }
                }
                
                return $config['default_price'] ?? null;
                
            case 'price_based':
                $cartTotal = array_reduce($cart, function($total, $item) {
                    return $total + ($item['price'] * $item['quantity']);
                }, 0);
                
                $rates = $config['rates'] ?? [];
                
                foreach ($rates as $rate) {
                    if ($cartTotal >= $rate['min_amount'] && 
                        (is_null($rate['max_amount']) || $cartTotal <= $rate['max_amount'])) {
                        return $rate['price'];
                    }
                }
                
                return $config['default_price'] ?? null;
                
            default:
                return null;
        }
    }
    
    private function serializeShippingMethod(ShippingMethod $shippingMethod, bool $detailed = false): array
    {
        $data = [
            'id' => $shippingMethod->getId(),
            'name' => $shippingMethod->getName(),
            'code' => $shippingMethod->getCode(),
            'type' => $shippingMethod->getType(),
            'type_label' => $this->getTypeLabel($shippingMethod->getType()),
            'is_active' => $shippingMethod->isActive(),
            'position' => $shippingMethod->getPosition(),
            'created_at' => $shippingMethod->getCreatedAt() ? $shippingMethod->getCreatedAt()->format('Y-m-d\TH:i:sP') : null,
            'updated_at' => $shippingMethod->getUpdatedAt() ? $shippingMethod->getUpdatedAt()->format('Y-m-d\TH:i:sP') : null,
        ];
        
        if ($detailed) {
            $data['description'] = $shippingMethod->getDescription();
            $data['configuration'] = $shippingMethod->getConfiguration();
            $data['zones'] = array_map(function($zone) {
                return [
                    'id' => $zone->getId(),
                    'name' => $zone->getName(),
                    'code' => $zone->getCode(),
                ];
            }, $shippingMethod->getZones()->toArray());
        }
        
        return $data;
    }
    
    private function getTypeLabel(string $type): string
    {
        $types = [
            'flat_rate' => 'Tarif fixe',
            'free_shipping' => 'Livraison gratuite',
            'weight_based' => 'Par poids',
            'price_based' => 'Par montant',
            'pickup' => 'Retrait en magasin',
            'local_pickup' => 'Retrait local',
        ];
        
        return $types[$type] ?? ucfirst(str_replace('_', ' ', $type));
    }
    
    private function generateCode(string $name): string
    {
        $code = preg_replace('/[^a-z0-9]/', '_', strtolower($name));
        $code = preg_replace('/_+/', '_', $code);
        $code = trim($code, '_');
        
        // Vérifier si le code existe déjà
        $existing = $this->entityManager->getRepository(ShippingMethod::class)->findOneBy(['code' => $code]);
        $suffix = 1;
        $originalCode = $code;
        
        while ($existing) {
            $code = $originalCode . '_' . $suffix;
            $existing = $this->entityManager->getRepository(ShippingMethod::class)->findOneBy(['code' => $code]);
            $suffix++;
        }
        
        return $code;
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
