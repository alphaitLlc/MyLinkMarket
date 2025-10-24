<?php

namespace App\Controller\Api;

use App\Entity\User;
use App\Entity\Referral;
use App\Entity\ReferralReward;
use App\Entity\Coupon;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\Validator\Validator\ValidatorInterface;

#[Route('/api/referrals')]
class ReferralController extends AbstractController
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

    #[Route('', name: 'api_referrals_info', methods: ['GET'])]
    public function getReferralInfo(): JsonResponse
    {
        /** @var User $user */
        $user = $this->security->getUser();
        
        $referralCode = $user->getReferralCode();
        
        // Si l'utilisateur n'a pas encore de code de parrainage, on lui en crée un
        if (!$referralCode) {
            $referralCode = $this->generateUniqueReferralCode($user);
            $user->setReferralCode($referralCode);
            $this->entityManager->flush();
        }
        
        $referralLink = $this->generateReferralLink($referralCode);
        
        // Récupérer les statistiques de parrainage
        $stats = $this->getReferralStats($user);
        
        return $this->json([
            'success' => true,
            'data' => [
                'referral_code' => $referralCode,
                'referral_link' => $referralLink,
                'stats' => $stats,
                'rewards' => $this->getAvailableRewards(),
            ],
        ]);
    }

    #[Route('/validate/{code}', name: 'api_referrals_validate', methods: ['GET'])]
    public function validateReferralCode(string $code): JsonResponse
    {
        $referrer = $this->entityManager->getRepository(User::class)
            ->findOneBy(['referralCode' => $code]);
            
        if (!$referrer) {
            return $this->json([
                'success' => false,
                'message' => 'Code de parrainage invalide',
            ], 404);
        }
        
        return $this->json([
            'success' => true,
            'data' => [
                'code' => $code,
                'referrer_name' => $referrer->getFullName() ?? $referrer->getEmail(),
            ],
        ]);
    }

    #[Route('/rewards', name: 'api_referrals_rewards', methods: ['GET'])]
    public function getRewards(): JsonResponse
    {
        $user = $this->security->getUser();
        
        $rewards = $this->entityManager->getRepository(ReferralReward::class)
            ->findBy(['user' => $user], ['createdAt' => 'DESC']);
        
        return $this->json([
            'success' => true,
            'data' => array_map([$this, 'serializeReward'], $rewards),
        ]);
    }

    #[Route('/redeem/{rewardId}', name: 'api_referrals_redeem', methods: ['POST'])]
    public function redeemReward(int $rewardId): JsonResponse
    {
        $user = $this->security->getUser();
        
        $reward = $this->entityManager->getRepository(ReferralReward::class)
            ->findOneBy([
                'id' => $rewardId,
                'user' => $user,
                'status' => 'pending',
            ]);
            
        if (!$reward) {
            return $this->json([
                'success' => false,
                'message' => 'Récompense non trouvée ou déjà utilisée',
            ], 404);
        }
        
        // Vérifier si la récompense est un code promo
        if ($reward->getType() === 'coupon') {
            $coupon = new Coupon();
            $coupon->setCode($this->generateCouponCode());
            $coupon->setType('fixed');
            $coupon->setValue($reward->getValue());
            $coupon->setMaxUses(1);
            $coupon->setUsedCount(0);
            $coupon->setStartsAt(new \DateTimeImmutable());
            $coupon->setExpiresAt((new \DateTimeImmutable())->modify('+30 days'));
            $coupon->setCreatedBy($user);
            
            $this->entityManager->persist($coupon);
            
            // Marquer la récompense comme utilisée
            $reward->setStatus('redeemed');
            $reward->setRedeemedAt(new \DateTimeImmutable());
            $reward->setMetadata(array_merge(
                $reward->getMetadata() ?? [],
                ['coupon_code' => $coupon->getCode()]
            ));
            
            $this->entityManager->flush();
            
            return $this->json([
                'success' => true,
                'message' => 'Code promo généré avec succès',
                'data' => [
                    'coupon_code' => $coupon->getCode(),
                    'value' => $coupon->getValue(),
                    'expires_at' => $coupon->getExpiresAt()->format('Y-m-d H:i:s'),
                ],
            ]);
        }
        
        // Autres types de récompenses...
        
        return $this->json([
            'success' => false,
            'message' => 'Type de récompense non géré',
        ], 400);
    }

    #[Route('/history', name: 'api_referrals_history', methods: ['GET'])]
    public function getReferralHistory(Request $request): JsonResponse
    {
        $user = $this->security->getUser();
        $page = $request->query->getInt('page', 1);
        $limit = $request->query->getInt('limit', 20);
        
        $queryBuilder = $this->entityManager->createQueryBuilder()
            ->select('r')
            ->from(Referral::class, 'r')
            ->where('r.referrer = :user')
            ->setParameter('user', $user)
            ->orderBy('r.createdAt', 'DESC');
        
        $total = (clone $queryBuilder)->select('COUNT(r.id)')->getQuery()->getSingleScalarResult();
        
        $referrals = $queryBuilder->setFirstResult(($page - 1) * $limit)
            ->setMaxResults($limit)
            ->getQuery()
            ->getResult();
        
        return $this->json([
            'success' => true,
            'data' => array_map([$this, 'serializeReferral'], $referrals),
            'meta' => [
                'total' => (int) $total,
                'page' => $page,
                'limit' => $limit,
                'pages' => ceil($total / $limit),
            ],
        ]);
    }

    #[Route('/share-methods', name: 'api_referrals_share_methods', methods: ['GET'])]
    public function getShareMethods(): JsonResponse
    {
        $user = $this->security->getUser();
        $referralCode = $user->getReferralCode();
        $referralLink = $this->generateReferralLink($referralCode);
        
        $shareText = "Rejoins-moi sur notre plateforme avec mon code de parrainage : {$referralCode}";
        
        return $this->json([
            'success' => true,
            'data' => [
                'email' => [
                    'subject' => 'Rejoins-moi sur notre plateforme',
                    'body' => "Salut!\n\nJe t'invite à me rejoindre sur notre plateforme avec mon code de parrainage : {$referralCode}\n\nClique sur ce lien pour t'inscrire : {$referralLink}\n\nÀ bientôt !",
                ],
                'whatsapp' => [
                    'text' => rawurlencode($shareText),
                    'url' => "https://wa.me/?text=" . rawurlencode("{$shareText} - {$referralLink}"),
                ],
                'facebook' => [
                    'url' => "https://www.facebook.com/sharer/sharer.php?u=" . rawurlencode($referralLink) . "&quote=" . rawurlencode($shareText),
                ],
                'twitter' => [
                    'text' => rawurlencode($shareText),
                    'url' => "https://twitter.com/intent/tweet?text=" . rawurlencode("{$shareText} - {$referralLink}"),
                ],
                'linkedin' => [
                    'url' => "https://www.linkedin.com/sharing/share-offsite/?url=" . rawurlencode($referralLink),
                ],
                'copy_link' => [
                    'text' => $referralLink,
                ],
            ],
        ]);
    }

    private function generateUniqueReferralCode(User $user): string
    {
        $code = strtoupper(substr(preg_replace('/[^a-zA-Z0-9]/', '', $user->getUsername() ?: 'USER'), 0, 6));
        $code = $code ?: 'USER' . $user->getId();
        
        // Vérifier si le code existe déjà
        $existingUser = $this->entityManager->getRepository(User::class)
            ->findOneBy(['referralCode' => $code]);
            
        if ($existingUser) {
            // Ajouter un suffixe numérique unique
            $suffix = 1;
            do {
                $newCode = $code . $suffix;
                $existingUser = $this->entityManager->getRepository(User::class)
                    ->findOneBy(['referralCode' => $newCode]);
                $suffix++;
            } while ($existingUser);
            
            $code = $newCode;
        }
        
        return $code;
    }
    
    private function generateReferralLink(string $code): string
    {
        // Remplacez par votre domaine réel
        $baseUrl = 'https://votresite.com';
        return "{$baseUrl}/register?ref={$code}";
    }
    
    private function getReferralStats(User $user): array
    {
        $referralRepo = $this->entityManager->getRepository(Referral::class);
        $rewardRepo = $this->entityManager->getRepository(ReferralReward::class);
        
        $totalReferrals = (int) $referralRepo->count(['referrer' => $user]);
        $activeReferrals = (int) $referralRepo->createQueryBuilder('r')
            ->select('COUNT(r.id)')
            ->join('r.referee', 'u')
            ->where('r.referrer = :user')
            ->andWhere('u.lastLogin >= :thirtyDaysAgo')
            ->setParameter('user', $user)
            ->setParameter('thirtyDaysAgo', new \DateTimeImmutable('-30 days'))
            ->getQuery()
            ->getSingleScalarResult();
            
        $totalEarned = (float) $rewardRepo->createQueryBuilder('r')
            ->select('COALESCE(SUM(r.value), 0)')
            ->where('r.user = :user')
            ->andWhere('r.status = :status')
            ->setParameter('user', $user)
            ->setParameter('status', 'redeemed')
            ->getQuery()
            ->getSingleScalarResult();
            
        $pendingRewards = (float) $rewardRepo->createQueryBuilder('r')
            ->select('COALESCE(SUM(r.value), 0)')
            ->where('r.user = :user')
            ->andWhere('r.status = :status')
            ->setParameter('user', $user)
            ->setParameter('status', 'pending')
            ->getQuery()
            ->getSingleScalarResult();
            
        $nextReward = $this->getNextReward($totalReferrals);
        
        return [
            'total_referrals' => $totalReferrals,
            'active_referrals' => $activeReferrals,
            'total_earned' => $totalEarned,
            'pending_rewards' => $pendingRewards,
            'next_reward' => $nextReward,
            'referral_goal' => $nextReward ? $nextReward['required_referrals'] - $totalReferrals : 0,
        ];
    }
    
    private function getAvailableRewards(): array
    {
        // Définir les récompenses disponibles
        $rewards = [
            5 => [
                'type' => 'coupon',
                'value' => 10.0,
                'description' => 'Code promo de 10€',
                'icon' => 'gift',
            ],
            10 => [
                'type' => 'coupon',
                'value' => 25.0,
                'description' => 'Code promo de 25€',
                'icon' => 'gift',
            ],
            25 => [
                'type' => 'coupon',
                'value' => 50.0,
                'description' => 'Code promo de 50€',
                'icon' => 'gift',
            ],
            50 => [
                'type' => 'cash',
                'value' => 100.0,
                'description' => '100€ en espèces',
                'icon' => 'euro',
            ],
        ];
        
        return $rewards;
    }
    
    private function getNextReward(int $currentReferrals): ?array
    {
        $rewards = $this->getAvailableRewards();
        ksort($rewards);
        
        foreach ($rewards as $requiredReferrals => $reward) {
            if ($currentReferrals < $requiredReferrals) {
                return [
                    'required_referrals' => $requiredReferrals,
                    'reward' => $reward,
                ];
            }
        }
        
        return null;
    }
    
    private function generateCouponCode(): string
    {
        $characters = '0123456789ABCDEFGHIJKLMNOPQRSTUVWXYZ';
        $code = '';
        
        for ($i = 0; $i < 8; $i++) {
            if ($i > 0 && $i % 4 === 0) {
                $code .= '-';
            }
            $code .= $characters[rand(0, strlen($characters) - 1)];
        }
        
        return $code;
    }
    
    private function serializeReferral(Referral $referral): array
    {
        $referee = $referral->getReferee();
        
        return [
            'id' => $referral->getId(),
            'referee' => [
                'id' => $referee->getId(),
                'email' => $referee->getEmail(),
                'full_name' => $referee->getFullName(),
                'avatar' => $referee->getAvatarUrl(),
            ],
            'status' => $referral->getStatus(),
            'reward_earned' => $referral->getRewardEarned(),
            'created_at' => $referral->getCreatedAt() ? $referral->getCreatedAt()->format('Y-m-d\TH:i:sP') : null,
            'completed_at' => $referral->getCompletedAt() ? $referral->getCompletedAt()->format('Y-m-d\TH:i:sP') : null,
        ];
    }
    
    private function serializeReward(ReferralReward $reward): array
    {
        return [
            'id' => $reward->getId(),
            'type' => $reward->getType(),
            'value' => $reward->getValue(),
            'status' => $reward->getStatus(),
            'description' => $reward->getDescription(),
            'created_at' => $reward->getCreatedAt() ? $reward->getCreatedAt()->format('Y-m-d\TH:i:sP') : null,
            'redeemed_at' => $reward->getRedeemedAt() ? $reward->getRedeemedAt()->format('Y-m-d\TH:i:sP') : null,
            'metadata' => $reward->getMetadata(),
        ];
    }
}
