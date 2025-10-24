<?php

namespace App\Controller\Api;

use App\Entity\Cart;
use App\Entity\CartItem;
use App\Entity\Product;
use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Bundle\SecurityBundle\Security;

#[Route('/api/cart')]
class CartController extends AbstractController
{
    private EntityManagerInterface $entityManager;
    private Security $security;

    public function __construct(EntityManagerInterface $entityManager, Security $security)
    {
        $this->entityManager = $entityManager;
        $this->security = $security;
    }

    #[Route('', name: 'api_cart_show', methods: ['GET'])]
    public function show(): JsonResponse
    {
        $user = $this->security->getUser();
        $cart = $this->getOrCreateCart($user);

        return $this->json([
            'success' => true,
            'data' => $this->serializeCart($cart),
        ]);
    }

    #[Route('/items', name: 'api_cart_add_item', methods: ['POST'])]
    public function addItem(Request $request): JsonResponse
    {
        $user = $this->security->getUser();
        $cart = $this->getOrCreateCart($user);

        $data = json_decode($request->getContent(), true);
        $productId = $data['productId'] ?? null;
        $quantity = $data['quantity'] ?? 1;

        if (!$productId) {
            return $this->json([
                'success' => false,
                'message' => 'Product ID is required',
            ], 400);
        }

        $product = $this->entityManager->getRepository(Product::class)->find($productId);
        if (!$product) {
            return $this->json([
                'success' => false,
                'message' => 'Product not found',
            ], 404);
        }

        // Vérifier si le produit est déjà dans le panier
        $existingItem = null;
        foreach ($cart->getItems() as $item) {
            if ($item->getProduct()->getId() === $product->getId()) {
                $existingItem = $item;
                break;
            }
        }

        if ($existingItem) {
            // Mettre à jour la quantité
            $newQuantity = $existingItem->getQuantity() + $quantity;
            if ($newQuantity <= 0) {
                $this->entityManager->remove($existingItem);
            } else {
                $existingItem->setQuantity($newQuantity);
            }
        } elseif ($quantity > 0) {
            // Ajouter un nouvel élément
            $cartItem = new CartItem();
            $cartItem->setCart($cart);
            $cartItem->setProduct($product);
            $cartItem->setQuantity($quantity);
            $cartItem->setUnitPrice($product->getPrice());
            
            $this->entityManager->persist($cartItem);
            $cart->addItem($cartItem);
        }

        $this->entityManager->flush();

        return $this->json([
            'success' => true,
            'data' => $this->serializeCart($cart),
        ]);
    }

    #[Route('/items/{id}', name: 'api_cart_update_item', methods: ['PUT'])]
    public function updateItem(int $id, Request $request): JsonResponse
    {
        $user = $this->security->getUser();
        $cart = $this->getOrCreateCart($user);
        
        $cartItem = $this->entityManager->getRepository(CartItem::class)->findOneBy([
            'id' => $id,
            'cart' => $cart,
        ]);

        if (!$cartItem) {
            return $this->json([
                'success' => false,
                'message' => 'Item not found in cart',
            ], 404);
        }

        $data = json_decode($request->getContent(), true);
        $quantity = $data['quantity'] ?? 1;

        if ($quantity <= 0) {
            $this->entityManager->remove($cartItem);
        } else {
            $cartItem->setQuantity($quantity);
        }

        $this->entityManager->flush();

        return $this->json([
            'success' => true,
            'data' => $this->serializeCart($cart),
        ]);
    }

    #[Route('/items/{id}', name: 'api_cart_remove_item', methods: ['DELETE'])]
    public function removeItem(int $id): JsonResponse
    {
        $user = $this->security->getUser();
        $cart = $this->getOrCreateCart($user);
        
        $cartItem = $this->entityManager->getRepository(CartItem::class)->findOneBy([
            'id' => $id,
            'cart' => $cart,
        ]);

        if ($cartItem) {
            $this->entityManager->remove($cartItem);
            $this->entityManager->flush();
        }

        return $this->json([
            'success' => true,
            'data' => $this->serializeCart($cart),
        ]);
    }

    #[Route('/clear', name: 'api_cart_clear', methods: ['POST'])]
    public function clearCart(): JsonResponse
    {
        $user = $this->security->getUser();
        $cart = $this->getOrCreateCart($user);

        foreach ($cart->getItems() as $item) {
            $this->entityManager->remove($item);
        }

        $this->entityManager->flush();

        return $this->json([
            'success' => true,
            'data' => $this->serializeCart($cart),
        ]);
    }

    private function getOrCreateCart(User $user): Cart
    {
        $cart = $this->entityManager->getRepository(Cart::class)->findOneBy([
            'user' => $user,
            'status' => 'active',
        ]);

        if (!$cart) {
            $cart = new Cart();
            $cart->setUser($user);
            $cart->setStatus('active');
            $cart->setCreatedAt(new \DateTime());
            $this->entityManager->persist($cart);
            $this->entityManager->flush();
        }

        return $cart;
    }

    private function serializeCart(Cart $cart): array
    {
        $items = [];
        $subtotal = 0;
        $totalItems = 0;

        foreach ($cart->getItems() as $item) {
            $product = $item->getProduct();
            $itemTotal = $item->getUnitPrice() * $item->getQuantity();
            $subtotal += $itemTotal;
            $totalItems += $item->getQuantity();

            $items[] = [
                'id' => $item->getId(),
                'product' => [
                    'id' => $product->getId(),
                    'name' => $product->getName(),
                    'price' => $product->getPrice(),
                    'image' => $product->getMainImage() ? $product->getMainImage()->getUrl() : null,
                    'slug' => $product->getSlug(),
                ],
                'quantity' => $item->getQuantity(),
                'unitPrice' => $item->getUnitPrice(),
                'total' => $itemTotal,
            ];
        }

        // Calculer les frais de livraison, taxes, etc.
        $shipping = 0; // À implémenter selon la logique de livraison
        $tax = $subtotal * 0.1; // Exemple: 10% de TVA
        $total = $subtotal + $shipping + $tax;

        return [
            'id' => $cart->getId(),
            'items' => $items,
            'summary' => [
                'subtotal' => $subtotal,
                'shipping' => $shipping,
                'tax' => $tax,
                'total' => $total,
                'totalItems' => $totalItems,
            ],
            'updatedAt' => $cart->getUpdatedAt() ? $cart->getUpdatedAt()->format('Y-m-d H:i:s') : null,
        ];
    }
}
