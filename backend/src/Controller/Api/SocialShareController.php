<?php

namespace App\Controller\Api;

use App\Entity\Product;
use App\Entity\SocialShare;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\Validator\Validator\ValidatorInterface;

#[Route('/api/social-shares')]
class SocialShareController extends AbstractController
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

    #[Route('', name: 'api_social_shares_list', methods: ['GET'])]
    public function listSocialShares(Request $request): JsonResponse
    {
        $user = $this->security->getUser();
        $isAdmin = $this->isGranted('ROLE_ADMIN');
        
        $page = $request->query->getInt('page', 1);
        $limit = $request->query->getInt('limit', 20);
        $type = $request->query->get('type');
        $platform = $request->query->get('platform');
        $userId = $request->query->get('user_id');
        $productId = $request->query->get('product_id');
        $sortBy = $request->query->get('sort_by', 'created_at');
        $sortOrder = $request->query->get('sort_order', 'desc');
        
        $queryBuilder = $this->entityManager->createQueryBuilder()
            ->select('s')
            ->from(SocialShare::class, 's')
            ->orderBy('s.' . $sortBy, strtoupper($sortOrder) === 'ASC' ? 'ASC' : 'DESC');
        
        if (!$isAdmin) {
            $queryBuilder->andWhere('s.user = :user')
                ->setParameter('user', $user);
        } elseif ($userId) {
            $queryBuilder->andWhere('s.user = :user')
                ->setParameter('user', $userId);
        }
        
        if ($type) {
            $queryBuilder->andWhere('s.type = :type')
                ->setParameter('type', $type);
        }
        
        if ($platform) {
            $queryBuilder->andWhere('s.platform = :platform')
                ->setParameter('platform', $platform);
        }
        
        if ($productId) {
            $queryBuilder->andWhere('s.product = :product')
                ->setParameter('product', $productId);
        }
        
        $total = (clone $queryBuilder)->select('COUNT(s.id)')->getQuery()->getSingleScalarResult();
        
        $socialShares = $queryBuilder->setFirstResult(($page - 1) * $limit)
            ->setMaxResults($limit)
            ->getQuery()
            ->getResult();
        
        return $this->json([
            'success' => true,
            'data' => array_map([$this, 'serializeSocialShare'], $socialShares),
            'meta' => [
                'total' => (int) $total,
                'page' => $page,
                'limit' => $limit,
                'pages' => ceil($total / $limit),
            ],
        ]);
    }

    #[Route('/platforms', name: 'api_social_shares_platforms', methods: ['GET'])]
    public function listAvailablePlatforms(): JsonResponse
    {
        $platforms = [
            [
                'id' => 'facebook',
                'name' => 'Facebook',
                'icon' => 'mdi:facebook',
                'share_url' => 'https://www.facebook.com/sharer/sharer.php?u={url}&quote={message}',
            ],
            [
                'id' => 'twitter',
                'name' => 'Twitter',
                'icon' => 'mdi:twitter',
                'share_url' => 'https://twitter.com/intent/tweet?url={url}&text={message}&hashtags={hashtags}',
            ],
            [
                'id' => 'linkedin',
                'name' => 'LinkedIn',
                'icon' => 'mdi:linkedin',
                'share_url' => 'https://www.linkedin.com/sharing/share-offsite/?url={url}',
            ],
            [
                'id' => 'pinterest',
                'name' => 'Pinterest',
                'icon' => 'mdi:pinterest',
                'share_url' => 'https://pinterest.com/pin/create/button/?url={url}&description={message}&media={image}',
            ],
            [
                'id' => 'whatsapp',
                'name' => 'WhatsApp',
                'icon' => 'mdi:whatsapp',
                'share_url' => 'https://wa.me/?text={message} {url}',
            ],
            [
                'id' => 'telegram',
                'name' => 'Telegram',
                'icon' => 'mdi:telegram',
                'share_url' => 'https://t.me/share/url?url={url}&text={message}',
            ],
            [
                'id' => 'email',
                'name' => 'Email',
                'icon' => 'mdi:email',
                'share_url' => 'mailto:?subject={title}&body={message} {url}',
            ],
        ];
        
        return $this->json([
            'success' => true,
            'data' => $platforms,
        ]);
    }

    #[Route('/share', name: 'api_social_shares_create', methods: ['POST'])]
    public function createSocialShare(Request $request): JsonResponse
    {
        $user = $this->security->getUser();
        $data = json_decode($request->getContent(), true);
        
        // Valider la plateforme
        $availablePlatforms = array_column($this->listAvailablePlatforms()->getContent()['data'], 'id');
        if (!in_array($data['platform'], $availablePlatforms)) {
            return $this->json([
                'success' => false,
                'message' => 'Plateforme non supportée',
            ], 400);
        }
        
        $socialShare = new SocialShare();
        $socialShare->setUser($user);
        $socialShare->setPlatform($data['platform']);
        $socialShare->setType($data['type'] ?? 'product');
        $socialShare->setUrl($data['url'] ?? null);
        $socialShare->setMessage($data['message'] ?? null);
        $socialShare->setShareCount(0);
        $socialShare->setClickCount(0);
        $socialShare->setCreatedAt(new \DateTimeImmutable());
        $socialShare->setUpdatedAt(new \DateTimeImmutable());
        $socialShare->setIsActive(true);
        
        if (isset($data['product_id'])) {
            $product = $this->entityManager->getRepository(Product::class)->find($data['product_id']);
            if ($product) {
                $socialShare->setProduct($product);
            }
        }
        
        $socialShare->setTrackingCode($this->generateTrackingCode());
        
        $errors = $this->validator->validate($socialShare);
        if (count($errors) > 0) {
            return $this->json([
                'success' => false,
                'errors' => $this->formatValidationErrors($errors),
            ], 400);
        }
        
        $this->entityManager->persist($socialShare);
        $this->entityManager->flush();
        
        $shareUrl = $this->generateShareUrl($socialShare);
        
        return $this->json([
            'success' => true,
            'data' => array_merge($this->serializeSocialShare($socialShare), [
                'share_url' => $shareUrl,
            ]),
            'message' => 'Partage créé avec succès',
        ], 201);
    }

    #[Route('/{id}', name: 'api_social_shares_show', methods: ['GET'])]
    public function showSocialShare(SocialShare $socialShare): JsonResponse
    {
        $this->denyAccessUnlessGranted('VIEW', $socialShare);
        
        return $this->json([
            'success' => true,
            'data' => array_merge($this->serializeSocialShare($socialShare, true), [
                'share_url' => $this->generateShareUrl($socialShare),
            ]),
        ]);
    }

    #[Route('/{trackingCode}/track', name: 'api_social_shares_track', methods: ['GET'])]
    public function trackSocialShare(string $trackingCode, Request $request): JsonResponse
    {
        $socialShare = $this->entityManager->getRepository(SocialShare::class)
            ->findOneBy(['trackingCode' => $trackingCode]);
            
        if (!$socialShare) {
            return $this->json([
                'success' => false,
                'message' => 'Partage non trouvé',
            ], 404);
        }
        
        if (!$socialShare->isActive()) {
            return $this->json([
                'success' => false,
                'message' => 'Ce partage n\'est plus actif',
            ], 403);
        }
        
        $socialShare->setClickCount($socialShare->getClickCount() + 1);
        $socialShare->setUpdatedAt(new \DateTimeImmutable());
        
        $trackingData = $socialShare->getTrackingData() ?? [];
        $trackingData[] = [
            'type' => 'click',
            'ip' => $request->getClientIp(),
            'user_agent' => $request->headers->get('User-Agent'),
            'referrer' => $request->headers->get('Referer'),
            'timestamp' => (new \DateTimeImmutable())->format('c'),
        ];
        
        $socialShare->setTrackingData($trackingData);
        $this->entityManager->flush();
        
        $targetUrl = $socialShare->getUrl() ?: $this->generateUrl('app_home', [], UrlGeneratorInterface::ABSOLUTE_URL);
        
        return $this->json([
            'success' => true,
            'redirect_url' => $targetUrl,
        ]);
    }

    #[Route('/{id}', name: 'api_social_shares_update', methods: ['PUT'])]
    public function updateSocialShare(SocialShare $socialShare, Request $request): JsonResponse
    {
        $this->denyAccessUnlessGranted('EDIT', $socialShare);
        
        $data = json_decode($request->getContent(), true);
        
        if (array_key_exists('platform', $data)) {
            $socialShare->setPlatform($data['platform']);
        }
        
        if (array_key_exists('message', $data)) {
            $socialShare->setMessage($data['message']);
        }
        
        if (array_key_exists('is_active', $data)) {
            $socialShare->setIsActive($data['is_active']);
        }
        
        if (array_key_exists('share_count', $data)) {
            $socialShare->setShareCount($data['share_count']);
        }
        
        if (array_key_exists('click_count', $data)) {
            $socialShare->setClickCount($data['click_count']);
        }
        
        $socialShare->setUpdatedAt(new \DateTimeImmutable());
        
        $errors = $this->validator->validate($socialShare);
        if (count($errors) > 0) {
            return $this->json([
                'success' => false,
                'errors' => $this->formatValidationErrors($errors),
            ], 400);
        }
        
        $this->entityManager->flush();
        
        return $this->json([
            'success' => true,
            'data' => array_merge($this->serializeSocialShare($socialShare, true), [
                'share_url' => $this->generateShareUrl($socialShare),
            ]),
            'message' => 'Partage mis à jour avec succès',
        ]);
    }

    #[Route('/{id}', name: 'api_social_shares_delete', methods: ['DELETE'])]
    public function deleteSocialShare(SocialShare $socialShare): JsonResponse
    {
        $this->denyAccessUnlessGranted('DELETE', $socialShare);
        
        $this->entityManager->remove($socialShare);
        $this->entityManager->flush();
        
        return $this->json([
            'success' => true,
            'message' => 'Partage supprimé avec succès',
        ]);
    }
    
    #[Route('/{id}/stats', name: 'api_social_shares_stats', methods: ['GET'])]
    public function getSocialShareStats(SocialShare $socialShare): JsonResponse
    {
        $this->denyAccessUnlessGranted('VIEW', $socialShare);
        
        $trackingData = $socialShare->getTrackingData() ?? [];
        
        $clicksByDate = [];
        $clicksByPlatform = [];
        $clicksByReferrer = [];
        
        foreach ($trackingData as $event) {
            if ($event['type'] === 'click') {
                $date = (new \DateTime($event['timestamp']))->format('Y-m-d');
                $clicksByDate[$date] = ($clicksByDate[$date] ?? 0) + 1;
                
                $platform = $this->detectPlatform($event['user_agent'] ?? '');
                $clicksByPlatform[$platform] = ($clicksByPlatform[$platform] ?? 0) + 1;
                
                $referrer = $event['referrer'] ? parse_url($event['referrer'], PHP_URL_HOST) : 'direct';
                $clicksByReferrer[$referrer] = ($clicksByReferrer[$referrer] ?? 0) + 1;
            }
        }
        
        arsort($clicksByPlatform);
        arsort($clicksByReferrer);
        
        return $this->json([
            'success' => true,
            'data' => [
                'total_clicks' => $socialShare->getClickCount(),
                'total_shares' => $socialShare->getShareCount(),
                'click_through_rate' => $socialShare->getShareCount() > 0 
                    ? ($socialShare->getClickCount() / $socialShare->getShareCount()) * 100 
                    : 0,
                'clicks_by_date' => $clicksByDate,
                'clicks_by_platform' => $clicksByPlatform,
                'clicks_by_referrer' => $clicksByReferrer,
                'tracking_data' => $trackingData,
            ],
        ]);
    }
    
    private function generateShareUrl(SocialShare $socialShare): string
    {
        $platforms = [
            'facebook' => 'https://www.facebook.com/sharer/sharer.php?u={url}&quote={message}',
            'twitter' => 'https://twitter.com/intent/tweet?url={url}&text={message}&hashtags={hashtags}',
            'linkedin' => 'https://www.linkedin.com/sharing/share-offsite/?url={url}',
            'pinterest' => 'https://pinterest.com/pin/create/button/?url={url}&description={message}&media={image}',
            'whatsapp' => 'https://wa.me/?text={message} {url}',
            'telegram' => 'https://t.me/share/url?url={url}&text={message}',
            'email' => 'mailto:?subject={title}&body={message} {url}',
        ];
        
        $trackingUrl = $this->generateUrl('api_social_shares_track', [
            'trackingCode' => $socialShare->getTrackingCode(),
        ], UrlGeneratorInterface::ABSOLUTE_URL);
        
        $url = $socialShare->getUrl() ?: $this->generateUrl('app_home', [], UrlGeneratorInterface::ABSOLUTE_URL);
        $message = urlencode($socialShare->getMessage() ?: 'Découvrez ce contenu intéressant');
        $hashtags = 'ecommerce,shopping';
        $title = urlencode('Partage intéressant');
        $image = $socialShare->getProduct() ? $socialShare->getProduct()->getMainImage() : '';
        
        $shareUrl = $platforms[$socialShare->getPlatform()] ?? $platforms['facebook'];
        
        return str_replace(
            ['{url}', '{message}', '{hashtags}', '{title}', '{image}'],
            [urlencode($trackingUrl), $message, $hashtags, $title, urlencode($image)],
            $shareUrl
        );
    }
    
    private function generateTrackingCode(): string
    {
        return bin2hex(random_bytes(16));
    }
    
    private function detectPlatform(string $userAgent): string
    {
        $userAgent = strtolower($userAgent);
        
        if (strpos($userAgent, 'mobile') !== false) {
            if (strpos($userAgent, 'iphone') !== false) return 'iPhone';
            if (strpos($userAgent, 'ipad') !== false) return 'iPad';
            if (strpos($userAgent, 'android') !== false) return 'Android';
            return 'Mobile';
        }
        
        if (strpos($userAgent, 'windows') !== false) return 'Windows';
        if (strpos($userAgent, 'macintosh') !== false) return 'Mac';
        if (strpos($userAgent, 'linux') !== false) return 'Linux';
        
        return 'Inconnu';
    }
    
    private function serializeSocialShare(SocialShare $socialShare, bool $detailed = false): array
    {
        $data = [
            'id' => $socialShare->getId(),
            'tracking_code' => $socialShare->getTrackingCode(),
            'platform' => $socialShare->getPlatform(),
            'platform_name' => ucfirst($socialShare->getPlatform()),
            'type' => $socialShare->getType(),
            'type_label' => $this->getTypeLabel($socialShare->getType()),
            'url' => $socialShare->getUrl(),
            'message' => $socialShare->getMessage(),
            'share_count' => $socialShare->getShareCount(),
            'click_count' => $socialShare->getClickCount(),
            'is_active' => $socialShare->isActive(),
            'created_at' => $socialShare->getCreatedAt() ? $socialShare->getCreatedAt()->format('Y-m-d\TH:i:sP') : null,
            'updated_at' => $socialShare->getUpdatedAt() ? $socialShare->getUpdatedAt()->format('Y-m-d\TH:i:sP') : null,
        ];
        
        if ($detailed) {
            $data['user'] = [
                'id' => $socialShare->getUser()->getId(),
                'email' => $socialShare->getUser()->getEmail(),
                'full_name' => $socialShare->getUser()->getFullName(),
            ];
            
            if ($socialShare->getProduct()) {
                $data['product'] = [
                    'id' => $socialShare->getProduct()->getId(),
                    'name' => $socialShare->getProduct()->getName(),
                    'slug' => $socialShare->getProduct()->getSlug(),
                    'price' => $socialShare->getProduct()->getPrice(),
                    'sale_price' => $socialShare->getProduct()->getSalePrice(),
                    'image' => $socialShare->getProduct()->getMainImage(),
                ];
            }
        }
        
        return $data;
    }
    
    private function getTypeLabel(string $type): string
    {
        $types = [
            'product' => 'Produit',
            'category' => 'Catégorie',
            'article' => 'Article',
            'page' => 'Page',
            'custom' => 'Personnalisé',
        ];
        
        return $types[$type] ?? ucfirst($type);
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
