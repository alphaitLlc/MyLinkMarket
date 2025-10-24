<?php

namespace App\Controller\Api;

use App\Entity\Order;
use App\Entity\Payment;
use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use App\Service\StripeService;
use Stripe\Stripe;
use Stripe\Checkout\Session;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Bundle\SecurityBundle\Security;

#[Route('/api/payments')]
class PaymentController extends AbstractController
{
    private EntityManagerInterface $entityManager;
    private Security $security;
    private StripeService $stripeService;

    public function __construct(
        EntityManagerInterface $entityManager,
        Security $security,
        StripeService $stripeService
    ) {
        $this->entityManager = $entityManager;
        $this->security = $security;
        $this->stripeService = $stripeService;
        
        // Configurez la clé secrète de Stripe
        Stripe::setApiKey($this->stripeService->getClient()->getConfig()->getApiKey());
    }

    #[Route('/create-checkout-session/{orderId}', name: 'api_payment_create_checkout_session', methods: ['POST'])]
    public function createCheckoutSession(int $orderId): JsonResponse
    {
        $user = $this->security->getUser();
        if (!$user) {
            return $this->json(['error' => 'Not authenticated'], 401);
        }

        $order = $this->entityManager->getRepository(Order::class)->findOneBy([
            'id' => $orderId,
            'user' => $user
        ]);

        if (!$order) {
            return $this->json(['error' => 'Order not found'], 404);
        }

        if ($order->getStatus() !== Order::STATUS_PENDING) {
            return $this->json(['error' => 'Order cannot be paid'], 400);
        }

        try {
            $lineItems = [];
            foreach ($order->getItems() as $item) {
                $lineItems[] = [
                    'price_data' => [
                        'currency' => 'eur', // ou la devise de votre choix
                        'product_data' => [
                            'name' => $item->getProduct()->getName(),
                        ],
                        'unit_amount' => $item->getUnitPrice() * 100, // Stripe utilise les centimes
                    ],
                    'quantity' => $item->getQuantity(),
                ];
            }

            $checkoutSession = Session::create([
                'payment_method_types' => ['card'],
                'line_items' => $lineItems,
                'mode' => 'payment',
                'success_url' => $this->generateUrl('payment_success', [], 0) . '?session_id={CHECKOUT_SESSION_ID}',
                'cancel_url' => $this->generateUrl('payment_cancel', [], 0) . '?order_id=' . $order->getId(),
                'client_reference_id' => $order->getId(),
                'metadata' => [
                    'order_id' => $order->getId(),
                ],
            ]);

            // Créer un enregistrement de paiement
            $payment = new Payment();
            $payment->setOrder($order);
            $payment->setAmount($order->getTotalAmount());
            $payment->setCurrency('eur');
            $payment->setStatus(Payment::STATUS_PENDING);
            $payment->setPaymentMethod('stripe');
            $payment->setTransactionId($checkoutSession->id);

            $this->entityManager->persist($payment);
            $this->entityManager->flush();

            return $this->json([
                'sessionId' => $checkoutSession->id,
                'publicKey' => $this->stripeSecretKey,
            ]);

        } catch (\Exception $e) {
            return $this->json([
                'error' => 'Error creating checkout session: ' . $e->getMessage()
            ], 500);
        }
    }

    #[Route('/webhook', name: 'api_payment_webhook', methods: ['POST'])]
    public function handleWebhook(Request $request): JsonResponse
    {
        $payload = $request->getContent();
        $sigHeader = $request->headers->get('stripe-signature');
        $event = null;

        try {
            $event = \Stripe\Webhook::constructEvent(
                $payload, $sigHeader, $this->stripeWebhookSecret
            );
        } catch (\UnexpectedValueException $e) {
            // Payload invalide
            return $this->json(['error' => 'Invalid payload'], 400);
        } catch (\Stripe\Exception\SignatureVerificationException $e) {
            // Signature invalide
            return $this->json(['error' => 'Invalid signature'], 400);
        }

        // Gérer l'événement
        switch ($event->type) {
            case 'checkout.session.completed':
                $session = $event->data->object;
                $this->handleCheckoutSessionCompleted($session);
                break;
            case 'payment_intent.succeeded':
                $paymentIntent = $event->data->object;
                $this->handlePaymentIntentSucceeded($paymentIntent);
                break;
            // Gérer d'autres types d'événements selon les besoins
        }

        return $this->json(['received' => true]);
    }

    private function handleCheckoutSessionCompleted(\Stripe\Checkout\Session $session): void
    {
        $orderId = $session->client_reference_id;
        $order = $this->entityManager->getRepository(Order::class)->find($orderId);
        
        if (!$order) {
            return;
        }

        $payment = $this->entityManager->getRepository(Payment::class)
            ->findOneBy(['transactionId' => $session->id]);

        if ($payment) {
            $payment->setStatus(Payment::STATUS_COMPLETED);
            $payment->setPaidAt(new \DateTimeImmutable());
            $this->entityManager->flush();
        }

        // Mettre à jour le statut de la commande
        $order->setStatus(Order::STATUS_PAID);
        $this->entityManager->flush();
    }

    private function handlePaymentIntentSucceeded(\Stripe\PaymentIntent $paymentIntent): void
    {
        // Implémentez la logique pour gérer un paiement réussi
        // Cela peut être utile pour les paiements qui ne passent pas par le checkout
    }
}
