<?php

namespace App\Controller\Api;

use App\Entity\Order;
use App\Entity\RecurringPayment;
use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\Validator\Validator\ValidatorInterface;

#[Route('/api/recurring-payments')]
class RecurringPaymentController extends AbstractController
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

    #[Route('', name: 'api_recurring_payments_list', methods: ['GET'])]
    public function listRecurringPayments(Request $request): JsonResponse
    {
        $user = $this->security->getUser();
        $isAdmin = $this->isGranted('ROLE_ADMIN');
        
        $page = $request->query->getInt('page', 1);
        $limit = $request->query->getInt('limit', 20);
        $status = $request->query->get('status');
        $userId = $request->query->get('user_id');
        
        $queryBuilder = $this->entityManager->createQueryBuilder()
            ->select('rp')
            ->from(RecurringPayment::class, 'rp')
            ->orderBy('rp.nextPaymentDate', 'ASC');
        
        // Les utilisateurs non administrateurs ne voient que leurs propres paiements
        if (!$isAdmin) {
            $queryBuilder->andWhere('rp.user = :user')
                ->setParameter('user', $user);
        } elseif ($userId) {
            // Filtrage par utilisateur pour les administrateurs
            $targetUser = $this->entityManager->getRepository(User::class)->find($userId);
            if ($targetUser) {
                $queryBuilder->andWhere('rp.user = :user')
                    ->setParameter('user', $targetUser);
            }
        }
        
        if ($status) {
            $queryBuilder->andWhere('rp.status = :status')
                ->setParameter('status', $status);
        }
        
        $total = (clone $queryBuilder)->select('COUNT(rp.id)')->getQuery()->getSingleScalarResult();
        
        $recurringPayments = $queryBuilder->setFirstResult(($page - 1) * $limit)
            ->setMaxResults($limit)
            ->getQuery()
            ->getResult();
        
        return $this->json([
            'success' => true,
            'data' => array_map([$this, 'serializeRecurringPayment'], $recurringPayments),
            'meta' => [
                'total' => (int) $total,
                'page' => $page,
                'limit' => $limit,
                'pages' => ceil($total / $limit),
            ],
        ]);
    }

    #[Route('/{id}', name: 'api_recurring_payments_show', methods: ['GET'])]
    public function showRecurringPayment(RecurringPayment $recurringPayment): JsonResponse
    {
        $this->denyAccessUnlessGranted('VIEW', $recurringPayment);
        
        return $this->json([
            'success' => true,
            'data' => $this->serializeRecurringPayment($recurringPayment, true),
        ]);
    }

    #[Route('', name: 'api_recurring_payments_create', methods: ['POST'])]
    public function createRecurringPayment(Request $request): JsonResponse
    {
        $user = $this->security->getUser();
        $data = json_decode($request->getContent(), true);
        
        $recurringPayment = new RecurringPayment();
        $recurringPayment->setUser($user);
        $recurringPayment->setStatus('active');
        $recurringPayment->setIntervalUnit($data['interval_unit'] ?? 'month');
        $recurringPayment->setIntervalValue($data['interval_value'] ?? 1);
        $recurringPayment->setAmount($data['amount']);
        $recurringPayment->setCurrency($data['currency'] ?? 'EUR');
        $recurringPayment->setDescription($data['description'] ?? null);
        $recurringPayment->setMetadata($data['metadata'] ?? []);
        $recurringPayment->setStartDate(new \DateTimeImmutable($data['start_date'] ?? 'now'));
        
        // Calculer la date du prochain paiement
        $nextPaymentDate = $this->calculateNextPaymentDate(
            $recurringPayment->getStartDate(),
            $recurringPayment->getIntervalUnit(),
            $recurringPayment->getIntervalValue()
        );
        $recurringPayment->setNextPaymentDate($nextPaymentDate);
        
        // Associer la commande initiale si fournie
        if (isset($data['initial_order_id'])) {
            $order = $this->entityManager->getRepository(Order::class)->find($data['initial_order_id']);
            if ($order) {
                $recurringPayment->setInitialOrder($order);
            }
        }
        
        $errors = $this->validator->validate($recurringPayment);
        if (count($errors) > 0) {
            return $this->json([
                'success' => false,
                'errors' => $this->formatValidationErrors($errors),
            ], 400);
        }
        
        $this->entityManager->persist($recurringPayment);
        $this->entityManager->flush();
        
        return $this->json([
            'success' => true,
            'data' => $this->serializeRecurringPayment($recurringPayment, true),
        ], 201);
    }

    #[Route('/{id}', name: 'api_recurring_payments_update', methods: ['PUT'])]
    public function updateRecurringPayment(RecurringPayment $recurringPayment, Request $request): JsonResponse
    {
        $this->denyAccessUnlessGranted('EDIT', $recurringPayment);
        
        $data = json_decode($request->getContent(), true);
        
        if (array_key_exists('status', $data)) {
            $recurringPayment->setStatus($data['status']);
        }
        
        if (array_key_exists('interval_unit', $data)) {
            $recurringPayment->setIntervalUnit($data['interval_unit']);
        }
        
        if (array_key_exists('interval_value', $data)) {
            $recurringPayment->setIntervalValue($data['interval_value']);
        }
        
        if (array_key_exists('amount', $data)) {
            $recurringPayment->setAmount($data['amount']);
        }
        
        if (array_key_exists('currency', $data)) {
            $recurringPayment->setCurrency($data['currency']);
        }
        
        if (array_key_exists('description', $data)) {
            $recurringPayment->setDescription($data['description']);
        }
        
        if (array_key_exists('metadata', $data) && is_array($data['metadata'])) {
            $recurringPayment->setMetadata(array_merge(
                $recurringPayment->getMetadata() ?? [],
                $data['metadata']
            ));
        }
        
        // Si l'intervalle ou la date de début a changé, recalculer la prochaine date de paiement
        if (isset($data['interval_unit']) || isset($data['interval_value']) || isset($data['start_date'])) {
            $startDate = isset($data['start_date']) 
                ? new \DateTimeImmutable($data['start_date'])
                : $recurringPayment->getStartDate();
                
            $intervalUnit = $data['interval_unit'] ?? $recurringPayment->getIntervalUnit();
            $intervalValue = $data['interval_value'] ?? $recurringPayment->getIntervalValue();
            
            $nextPaymentDate = $this->calculateNextPaymentDate($startDate, $intervalUnit, $intervalValue);
            $recurringPayment->setNextPaymentDate($nextPaymentDate);
        }
        
        $recurringPayment->setUpdatedAt(new \DateTimeImmutable());
        
        $errors = $this->validator->validate($recurringPayment);
        if (count($errors) > 0) {
            return $this->json([
                'success' => false,
                'errors' => $this->formatValidationErrors($errors),
            ], 400);
        }
        
        $this->entityManager->flush();
        
        return $this->json([
            'success' => true,
            'data' => $this->serializeRecurringPayment($recurringPayment, true),
        ]);
    }

    #[Route('/{id}/cancel', name: 'api_recurring_payments_cancel', methods: ['POST'])]
    public function cancelRecurringPayment(RecurringPayment $recurringPayment): JsonResponse
    {
        $this->denyAccessUnlessGranted('EDIT', $recurringPayment);
        
        if ($recurringPayment->getStatus() === 'cancelled') {
            return $this->json([
                'success' => false,
                'message' => 'Ce paiement récurrent est déjà annulé',
            ], 400);
        }
        
        $recurringPayment->setStatus('cancelled');
        $recurringPayment->setCancelledAt(new \DateTimeImmutable());
        $recurringPayment->setUpdatedAt(new \DateTimeImmutable());
        
        $this->entityManager->flush();
        
        return $this->json([
            'success' => true,
            'data' => $this->serializeRecurringPayment($recurringPayment, true),
            'message' => 'Paiement récurrent annulé avec succès',
        ]);
    }

    #[Route('/{id}/process', name: 'api_recurring_payments_process', methods: ['POST'])]
    public function processRecurringPayment(RecurringPayment $recurringPayment, Request $request): JsonResponse
    {
        $this->denyAccessUnlessGranted('EDIT', $recurringPayment);
        
        if ($recurringPayment->getStatus() !== 'active') {
            return $this->json([
                'success' => false,
                'message' => 'Seuls les paiements récurrents actifs peuvent être traités',
            ], 400);
        }
        
        $now = new \DateTimeImmutable();
        if ($recurringPayment->getNextPaymentDate() > $now) {
            return $this->json([
                'success' => false,
                'message' => 'La date du prochain paiement n\'est pas encore atteinte',
            ], 400);
        }
        
        // Ici, vous devriez intégrer avec votre passerelle de paiement pour traiter le paiement
        // Ceci est un exemple simplifié
        $paymentData = [
            'amount' => $recurringPayment->getAmount(),
            'currency' => $recurringPayment->getCurrency(),
            'description' => $recurringPayment->getDescription() ?? 'Paiement récurrent #' . $recurringPayment->getId(),
            'metadata' => array_merge($recurringPayment->getMetadata() ?? [], [
                'recurring_payment_id' => $recurringPayment->getId(),
                'user_id' => $recurringPayment->getUser()->getId(),
            ]),
        ];
        
        // Simuler un traitement de paiement réussi
        $paymentSuccessful = true; // Remplacer par l'appel réel à l'API de paiement
        
        if ($paymentSuccessful) {
            // Créer un enregistrement de paiement
            $payment = new \App\Entity\Payment();
            $payment->setUser($recurringPayment->getUser());
            $payment->setAmount($recurringPayment->getAmount());
            $payment->setCurrency($recurringPayment->getCurrency());
            $payment->setStatus('completed');
            $payment->setPaymentMethod('card'); // À adapter selon votre logique
            $payment->setTransactionId(uniqid('rcpt_'));
            $payment->setMetadata([
                'recurring_payment_id' => $recurringPayment->getId(),
                'type' => 'recurring',
            ]);
            $payment->setCreatedAt($now);
            
            $this->entityManager->persist($payment);
            
            // Mettre à jour le paiement récurrent
            $recurringPayment->setLastPaymentDate($now);
            $recurringPayment->setNextPaymentDate(
                $this->calculateNextPaymentDate(
                    $now,
                    $recurringPayment->getIntervalUnit(),
                    $recurringPayment->getIntervalValue()
                )
            );
            $recurringPayment->incrementTotalCycles();
            $recurringPayment->setUpdatedAt($now);
            
            // Si un nombre maximum de cycles est défini et atteint, annuler l'abonnement
            if ($recurringPayment->getMaxCycles() > 0 && 
                $recurringPayment->getTotalCycles() >= $recurringPayment->getMaxCycles()) {
                $recurringPayment->setStatus('completed');
                $recurringPayment->setEndedAt($now);
            }
            
            $this->entityManager->flush();
            
            return $this->json([
                'success' => true,
                'data' => [
                    'payment_id' => $payment->getId(),
                    'transaction_id' => $payment->getTransactionId(),
                    'amount' => $payment->getAmount(),
                    'currency' => $payment->getCurrency(),
                    'status' => $payment->getStatus(),
                    'next_payment_date' => $recurringPayment->getNextPaymentDate() ? 
                        $recurringPayment->getNextPaymentDate()->format('Y-m-d\TH:i:sP') : null,
                    'total_cycles' => $recurringPayment->getTotalCycles(),
                ],
                'message' => 'Paiement traité avec succès',
            ]);
        } else {
            // En cas d'échec du paiement
            $recurringPayment->incrementFailureCount();
            $recurringPayment->setUpdatedAt($now);
            
            // Si le nombre d'échecs dépasse le maximum autorisé, annuler l'abonnement
            if ($recurringPayment->getFailureCount() >= 3) { // 3 tentatives par défaut
                $recurringPayment->setStatus('failed');
                $recurringPayment->setEndedAt($now);
                $statusMessage = 'Échec du paiement. L\'abonnement a été annulé après plusieurs tentatives.';
            } else {
                // Réessayer plus tard (dans 3 jours par exemple)
                $retryDate = $now->modify('+3 days');
                $recurringPayment->setNextPaymentDate($retryDate);
                $statusMessage = sprintf(
                    'Échec du paiement. Prochaine tentative le %s.',
                    $retryDate->format('d/m/Y')
                );
            }
            
            $this->entityManager->flush();
            
            return $this->json([
                'success' => false,
                'message' => $statusMessage,
                'next_retry_date' => $recurringPayment->getNextPaymentDate() ? 
                    $recurringPayment->getNextPaymentDate()->format('Y-m-d\TH:i:sP') : null,
                'failure_count' => $recurringPayment->getFailureCount(),
            ], 400);
        }
    }
    
    private function calculateNextPaymentDate(\DateTimeImmutable $startDate, string $unit, int $value): \DateTimeImmutable
    {
        $intervalSpec = 'P' . $value . strtoupper(substr($unit, 0, 1));
        
        // Pour les intervalles mensuels et annuels, utiliser add() avec DateInterval
        if (in_array($unit, ['month', 'year'])) {
            $interval = new \DateInterval('P' . $value . strtoupper(substr($unit, 0, 1)));
            return $startDate->add($interval);
        }
        
        // Pour les autres intervalles (jours, semaines)
        return $startDate->modify('+' . $value . ' ' . $unit);
    }
    
    private function serializeRecurringPayment(RecurringPayment $recurringPayment, bool $detailed = false): array
    {
        $data = [
            'id' => $recurringPayment->getId(),
            'status' => $recurringPayment->getStatus(),
            'status_label' => $this->getStatusLabel($recurringPayment->getStatus()),
            'amount' => $recurringPayment->getAmount(),
            'formatted_amount' => number_format($recurringPayment->getAmount(), 2, ',', ' ') . ' ' . $recurringPayment->getCurrency(),
            'currency' => $recurringPayment->getCurrency(),
            'interval' => [
                'value' => $recurringPayment->getIntervalValue(),
                'unit' => $recurringPayment->getIntervalUnit(),
                'label' => $this->getIntervalLabel($recurringPayment->getIntervalValue(), $recurringPayment->getIntervalUnit()),
            ],
            'start_date' => $recurringPayment->getStartDate() ? $recurringPayment->getStartDate()->format('Y-m-d\TH:i:sP') : null,
            'next_payment_date' => $recurringPayment->getNextPaymentDate() ? $recurringPayment->getNextPaymentDate()->format('Y-m-d\TH:i:sP') : null,
            'last_payment_date' => $recurringPayment->getLastPaymentDate() ? $recurringPayment->getLastPaymentDate()->format('Y-m-d\TH:i:sP') : null,
            'total_cycles' => $recurringPayment->getTotalCycles(),
            'failure_count' => $recurringPayment->getFailureCount(),
            'created_at' => $recurringPayment->getCreatedAt() ? $recurringPayment->getCreatedAt()->format('Y-m-d\TH:i:sP') : null,
            'updated_at' => $recurringPayment->getUpdatedAt() ? $recurringPayment->getUpdatedAt()->format('Y-m-d\TH:i:sP') : null,
        ];
        
        if ($detailed) {
            $data['description'] = $recurringPayment->getDescription();
            $data['metadata'] = $recurringPayment->getMetadata();
            $data['user'] = [
                'id' => $recurringPayment->getUser()->getId(),
                'email' => $recurringPayment->getUser()->getEmail(),
                'full_name' => $recurringPayment->getUser()->getFullName(),
            ];
            
            if ($recurringPayment->getInitialOrder()) {
                $data['initial_order'] = [
                    'id' => $recurringPayment->getInitialOrder()->getId(),
                    'number' => $recurringPayment->getInitialOrder()->getNumber(),
                    'total' => $recurringPayment->getInitialOrder()->getTotal(),
                    'currency' => $recurringPayment->getInitialOrder()->getCurrency(),
                ];
            }
        }
        
        return $data;
    }
    
    private function getStatusLabel(string $status): string
    {
        $statuses = [
            'active' => 'Actif',
            'paused' => 'En pause',
            'cancelled' => 'Annulé',
            'completed' => 'Terminé',
            'failed' => 'Échec',
        ];
        
        return $statuses[$status] ?? ucfirst($status);
    }
    
    private function getIntervalLabel(int $value, string $unit): string
    {
        $units = [
            'day' => ['jour', 'jours'],
            'week' => ['semaine', 'semaines'],
            'month' => ['mois', 'mois'],
            'year' => ['an', 'ans'],
        ];
        
        $unitLabels = $units[$unit] ?? [$unit, $unit];
        $label = $value > 1 ? $unitLabels[1] : $unitLabels[0];
        
        return $value . ' ' . $label;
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
