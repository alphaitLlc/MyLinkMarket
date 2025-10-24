<?php

namespace App\Controller\Api;

use App\Entity\Order;
use App\Entity\OrderItem;
use App\Entity\Cart;
use App\Entity\CartItem;
use App\Entity\User;
use App\Entity\Address;
use App\Entity\Payment;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\Validator\Validator\ValidatorInterface;

#[Route('/api/orders')]
class OrderController extends AbstractController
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

    #[Route('', name: 'api_orders_list', methods: ['GET'])]
    public function index(Request $request): JsonResponse
    {
        $user = $this->security->getUser();
        $page = $request->query->getInt('page', 1);
        $limit = $request->query->getInt('limit', 10);
        $status = $request->query->get('status');

        $queryBuilder = $this->entityManager->createQueryBuilder()
            ->select('o')
            ->from(Order::class, 'o')
            ->where('o.user = :user')
            ->setParameter('user', $user)
            ->orderBy('o.createdAt', 'DESC');

        if ($status) {
            $queryBuilder->andWhere('o.status = :status')
                ->setParameter('status', $status);
        }

        $paginator = new \Doctrine\ORM\Tools\Pagination\Paginator($queryBuilder->getQuery());
        $paginator->getQuery()
            ->setFirstResult($limit * ($page - 1))
            ->setMaxResults($limit);

        $orders = [];
        foreach ($paginator as $order) {
            $orders[] = $this->serializeOrder($order);
        }

        return $this->json([
            'success' => true,
            'data' => $orders,
            'pagination' => [
                'current_page' => $page,
                'items_per_page' => $limit,
                'total_items' => count($paginator),
                'total_pages' => ceil(count($paginator) / $limit),
            ],
        ]);
    }

    #[Route('/{id}', name: 'api_orders_show', methods: ['GET'])]
    public function show(int $id): JsonResponse
    {
        $user = $this->security->getUser();
        $order = $this->entityManager->getRepository(Order::class)->findOneBy([
            'id' => $id,
            'user' => $user,
        ]);

        if (!$order) {
            return $this->json([
                'success' => false,
                'message' => 'Order not found or access denied',
            ], 404);
        }

        return $this->json([
            'success' => true,
            'data' => $this->serializeOrder($order, true),
        ]);
    }

    #[Route('', name: 'api_orders_create', methods: ['POST'])]
    public function create(Request $request): JsonResponse
    {
        $user = $this->security->getUser();
        $data = json_decode($request->getContent(), true);

        // Valider les données de la commande
        $requiredFields = ['shippingAddressId', 'billingAddressId', 'paymentMethod'];
        foreach ($requiredFields as $field) {
            if (!isset($data[$field])) {
                return $this->json([
                    'success' => false,
                    'message' => sprintf('Field %s is required', $field),
                ], 400);
            }
        }

        // Récupérer l'adresse de livraison
        $shippingAddress = $this->entityManager->getRepository(Address::class)->findOneBy([
            'id' => $data['shippingAddressId'],
            'user' => $user,
        ]);

        if (!$shippingAddress) {
            return $this->json([
                'success' => false,
                'message' => 'Shipping address not found',
            ], 400);
        }

        // Récupérer l'adresse de facturation
        $billingAddress = $this->entityManager->getRepository(Address::class)->findOneBy([
            'id' => $data['billingAddressId'],
            'user' => $user,
        ]);

        if (!$billingAddress) {
            return $this->json([
                'success' => false,
                'message' => 'Billing address not found',
            ], 400);
        }

        // Récupérer le panier actif de l'utilisateur
        $cart = $this->entityManager->getRepository(Cart::class)->findOneBy([
            'user' => $user,
            'status' => 'active',
        ], ['id' => 'DESC']);

        if (!$cart || $cart->getItems()->count() === 0) {
            return $this->json([
                'success' => false,
                'message' => 'Your cart is empty',
            ], 400);
        }

        // Vérifier la disponibilité des produits
        foreach ($cart->getItems() as $cartItem) {
            $product = $cartItem->getProduct();
            if ($product->getStock() < $cartItem->getQuantity()) {
                return $this->json([
                    'success' => false,
                    'message' => sprintf('Insufficient stock for product: %s', $product->getName()),
                    'productId' => $product->getId(),
                    'availableStock' => $product->getStock(),
                ], 400);
            }
        }

        // Créer la commande
        $order = new Order();
        $order->setUser($user);
        $order->setOrderNumber(uniqid('ORD-'));
        $order->setStatus('pending');
        $order->setSubtotal($cart->getSubtotal());
        $order->setShipping($cart->getShippingCost());
        $order->setTax($cart->getTaxAmount());
        $order->setTotal($cart->getTotal());
        $order->setShippingAddress($shippingAddress);
        $order->setBillingAddress($billingAddress);
        $order->setNotes($data['notes'] ?? null);
        $order->setCreatedAt(new \DateTime());

        // Ajouter les articles de la commande
        foreach ($cart->getItems() as $cartItem) {
            $product = $cartItem->getProduct();
            
            $orderItem = new OrderItem();
            $orderItem->setOrder($order);
            $orderItem->setProduct($product);
            $orderItem->setProductName($product->getName());
            $orderItem->setQuantity($cartItem->getQuantity());
            $orderItem->setUnitPrice($cartItem->getUnitPrice());
            $orderItem->setTotal($cartItem->getTotalPrice());
            
            $this->entityManager->persist($orderItem);
            $order->addItem($orderItem);
            
            // Mettre à jour le stock
            $product->setStock($product->getStock() - $cartItem->getQuantity());
            $this->entityManager->persist($product);
        }

        // Créer un paiement
        $payment = new Payment();
        $payment->setOrder($order);
        $payment->setAmount($order->getTotal());
        $payment->setMethod($data['paymentMethod']);
        $payment->setStatus('pending');
        $payment->setCreatedAt(new \DateTime());
        
        $this->entityManager->persist($payment);
        $order->addPayment($payment);

        // Valider l'entité
        $errors = $this->validator->validate($order);
        if (count($errors) > 0) {
            $errorMessages = [];
            foreach ($errors as $error) {
                $errorMessages[$error->getPropertyPath()] = $error->getMessage();
            }
            
            return $this->json([
                'success' => false,
                'message' => 'Validation error',
                'errors' => $errorMessages,
            ], 400);
        }

        // Enregistrer la commande
        $this->entityManager->persist($order);
        
        // Vider le panier
        foreach ($cart->getItems() as $item) {
            $this->entityManager->remove($item);
        }
        $cart->setStatus('converted');
        
        $this->entityManager->flush();

        return $this->json([
            'success' => true,
            'data' => [
                'orderId' => $order->getId(),
                'orderNumber' => $order->getOrderNumber(),
                'status' => $order->getStatus(),
                'total' => $order->getTotal(),
                'paymentRequired' => true,
                'paymentUrl' => sprintf('/payment/process/%s', $payment->getId()),
            ],
        ], 201);
    }

    #[Route('/{id}/cancel', name: 'api_orders_cancel', methods: ['POST'])]
    public function cancel(int $id): JsonResponse
    {
        $user = $this->security->getUser();
        $order = $this->entityManager->getRepository(Order::class)->findOneBy([
            'id' => $id,
            'user' => $user,
        ]);

        if (!$order) {
            return $this->json([
                'success' => false,
                'message' => 'Order not found or access denied',
            ], 404);
        }

        // Vérifier si la commande peut être annulée
        if (!in_array($order->getStatus(), ['pending', 'processing'])) {
            return $this->json([
                'success' => false,
                'message' => 'Cannot cancel order with current status: ' . $order->getStatus(),
            ], 400);
        }

        // Mettre à jour le statut de la commande
        $order->setStatus('cancelled');
        $order->setCancelledAt(new \DateTime());
        $order->setCancellationReason('Cancelled by customer');

        // Rembourser le paiement si déjà effectué
        foreach ($order->getPayments() as $payment) {
            if ($payment->getStatus() === 'completed') {
                // Créer un remboursement
                $refund = new Payment();
                $refund->setOrder($order);
                $refund->setAmount(-$payment->getAmount());
                $refund->setMethod($payment->getMethod() . '_refund');
                $refund->setStatus('completed');
                $refund->setReference('REFUND-' . $payment->getReference());
                $refund->setCreatedAt(new \DateTime());
                
                $this->entityManager->persist($refund);
                $order->addPayment($refund);
            } elseif ($payment->getStatus() === 'pending') {
                $payment->setStatus('cancelled');
                $this->entityManager->persist($payment);
            }
        }

        // Restaurer le stock des produits
        foreach ($order->getItems() as $item) {
            $product = $item->getProduct();
            if ($product) {
                $product->setStock($product->getStock() + $item->getQuantity());
                $this->entityManager->persist($product);
            }
        }

        $this->entityManager->flush();

        // Envoyer une notification à l'utilisateur
        // $this->notificationService->sendOrderCancellation($order);

        return $this->json([
            'success' => true,
            'message' => 'Order has been cancelled',
            'data' => [
                'orderId' => $order->getId(),
                'status' => $order->getStatus(),
            ],
        ]);
    }

    private function serializeOrder(Order $order, bool $detailed = false): array
    {
        $data = [
            'id' => $order->getId(),
            'orderNumber' => $order->getOrderNumber(),
            'status' => $order->getStatus(),
            'subtotal' => $order->getSubtotal(),
            'shipping' => $order->getShipping(),
            'tax' => $order->getTax(),
            'total' => $order->getTotal(),
            'createdAt' => $order->getCreatedAt()->format('Y-m-d H:i:s'),
            'updatedAt' => $order->getUpdatedAt() ? $order->getUpdatedAt()->format('Y-m-d H:i:s') : null,
        ];

        if ($detailed) {
            // Détails de l'adresse de livraison
            $shippingAddress = $order->getShippingAddress();
            $billingAddress = $order->getBillingAddress();

            $data['shippingAddress'] = [
                'id' => $shippingAddress->getId(),
                'firstName' => $shippingAddress->getFirstName(),
                'lastName' => $shippingAddress->getLastName(),
                'company' => $shippingAddress->getCompany(),
                'addressLine1' => $shippingAddress->getAddressLine1(),
                'addressLine2' => $shippingAddress->getAddressLine2(),
                'city' => $shippingAddress->getCity(),
                'postalCode' => $shippingAddress->getPostalCode(),
                'country' => $shippingAddress->getCountry(),
                'phone' => $shippingAddress->getPhone(),
            ];

            // Détails de l'adresse de facturation
            $data['billingAddress'] = [
                'id' => $billingAddress->getId(),
                'firstName' => $billingAddress->getFirstName(),
                'lastName' => $billingAddress->getLastName(),
                'company' => $billingAddress->getCompany(),
                'addressLine1' => $billingAddress->getAddressLine1(),
                'addressLine2' => $billingAddress->getAddressLine2(),
                'city' => $billingAddress->getCity(),
                'postalCode' => $billingAddress->getPostalCode(),
                'country' => $billingAddress->getCountry(),
                'phone' => $billingAddress->getPhone(),
            ];

            // Articles de la commande
            $items = [];
            foreach ($order->getItems() as $item) {
                $items[] = [
                    'id' => $item->getId(),
                    'productId' => $item->getProduct() ? $item->getProduct()->getId() : null,
                    'productName' => $item->getProductName(),
                    'quantity' => $item->getQuantity(),
                    'unitPrice' => $item->getUnitPrice(),
                    'total' => $item->getTotal(),
                    'image' => $item->getProduct() && $item->getProduct()->getMainImage() 
                        ? $item->getProduct()->getMainImage()->getUrl() 
                        : null,
                ];
            }
            $data['items'] = $items;

            // Paiements
            $payments = [];
            foreach ($order->getPayments() as $payment) {
                $payments[] = [
                    'id' => $payment->getId(),
                    'amount' => $payment->getAmount(),
                    'method' => $payment->getMethod(),
                    'status' => $payment->getStatus(),
                    'reference' => $payment->getReference(),
                    'createdAt' => $payment->getCreatedAt()->format('Y-m-d H:i:s'),
                ];
            }
            $data['payments'] = $payments;

            // Historique des statuts
            $statusHistory = [];
            // À implémenter si vous avez un suivi d'historique des statuts
            
            $data['statusHistory'] = $statusHistory;
            $data['notes'] = $order->getNotes();
            $data['trackingNumber'] = $order->getTrackingNumber();
            $data['trackingUrl'] = $order->getTrackingUrl();
        }

        return $data;
    }
}
