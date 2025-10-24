<?php

namespace App\Controller\Api;

use App\Entity\Wishlist;
use App\Entity\WishlistItem;
use App\Entity\Product;
use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\Validator\Validator\ValidatorInterface;

#[Route('/api/wishlists')]
class WishlistController extends AbstractController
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

    #[Route('', name: 'api_wishlists_list', methods: ['GET'])]
    public function index(Request $request): JsonResponse
    {
        $user = $this->security->getUser();
        $wishlists = $this->entityManager->getRepository(Wishlist::class)
            ->findBy(['user' => $user], ['isDefault' => 'DESC', 'createdAt' => 'DESC']);

        return $this->json([
            'success' => true,
            'data' => array_map([$this, 'serializeWishlist'], $wishlists),
        ]);
    }

    #[Route('/{id}', name: 'api_wishlists_show', methods: ['GET'])]
    public function show(Wishlist $wishlist): JsonResponse
    {
        $this->denyAccessUnlessGranted('VIEW', $wishlist);

        return $this->json([
            'success' => true,
            'data' => $this->serializeWishlist($wishlist, true),
        ]);
    }

    #[Route('', name: 'api_wishlists_create', methods: ['POST'])]
    public function create(Request $request): JsonResponse
    {
        $user = $this->security->getUser();
        $data = json_decode($request->getContent(), true);
        
        $wishlist = new Wishlist();
        $wishlist->setUser($user);
        
        $this->updateWishlistFromData($wishlist, $data);
        
        // Si c'est la première wishlist, la définir comme par défaut
        $existingWishlists = $this->entityManager->getRepository(Wishlist::class)
            ->findBy(['user' => $user]);
            
        if (empty($existingWishlists)) {
            $wishlist->setIsDefault(true);
        } elseif (isset($data['isDefault']) && $data['isDefault']) {
            $this->resetDefaultWishlist($user);
            $wishlist->setIsDefault(true);
        }
        
        $errors = $this->validator->validate($wishlist);
        if (count($errors) > 0) {
            return $this->json([
                'success' => false,
                'errors' => $this->formatValidationErrors($errors),
            ], 400);
        }
        
        $this->entityManager->persist($wishlist);
        $this->entityManager->flush();
        
        return $this->json([
            'success' => true,
            'data' => $this->serializeWishlist($wishlist, true),
        ], 201);
    }

    #[Route('/{id}', name: 'api_wishlists_update', methods: ['PUT'])]
    public function update(Wishlist $wishlist, Request $request): JsonResponse
    {
        $this->denyAccessUnlessGranted('EDIT', $wishlist);
        
        $data = json_decode($request->getContent(), true);
        $this->updateWishlistFromData($wishlist, $data);
        
        // Gestion de la wishlist par défaut
        if (isset($data['isDefault']) && $data['isDefault'] && !$wishlist->getIsDefault()) {
            $this->resetDefaultWishlist($wishlist->getUser());
            $wishlist->setIsDefault(true);
        }
        
        $errors = $this->validator->validate($wishlist);
        if (count($errors) > 0) {
            return $this->json([
                'success' => false,
                'errors' => $this->formatValidationErrors($errors),
            ], 400);
        }
        
        $this->entityManager->flush();
        
        return $this->json([
            'success' => true,
            'data' => $this->serializeWishlist($wishlist, true),
        ]);
    }

    #[Route('/{id}/set-default', name: 'api_wishlists_set_default', methods: ['POST'])]
    public function setDefault(Wishlist $wishlist): JsonResponse
    {
        $this->denyAccessUnlessGranted('EDIT', $wishlist);
        
        $this->resetDefaultWishlist($wishlist->getUser());
        $wishlist->setIsDefault(true);
        $this->entityManager->flush();
        
        return $this->json([
            'success' => true,
            'message' => 'Wishlist définie comme liste par défaut',
        ]);
    }

    #[Route('/{id}', name: 'api_wishlists_delete', methods: ['DELETE'])]
    public function delete(Wishlist $wishlist): JsonResponse
    {
        $this->denyAccessUnlessGranted('DELETE', $wishlist);
        
        // Ne pas supprimer la dernière wishlist
        $userWishlists = $this->entityManager->getRepository(Wishlist::class)
            ->findBy(['user' => $wishlist->getUser()]);
            
        if (count($userWishlists) <= 1) {
            return $this->json([
                'success' => false,
                'message' => 'Vous ne pouvez pas supprimer votre dernière liste de souhaits',
            ], 400);
        }
        
        $this->entityManager->remove($wishlist);
        $this->entityManager->flush();
        
        // Si on a supprimé la wishlist par défaut, en définir une autre
        if ($wishlist->getIsDefault()) {
            $newDefault = $this->entityManager->getRepository(Wishlist::class)
                ->findOneBy([
                    'user' => $wishlist->getUser(),
                    'id' => ['!=', $wishlist->getId()]
                ], ['createdAt' => 'DESC']);
                
            if ($newDefault) {
                $newDefault->setIsDefault(true);
                $this->entityManager->flush();
            }
        }
        
        return $this->json([
            'success' => true,
            'message' => 'Wishlist supprimée avec succès',
        ]);
    }

    #[Route('/{id}/items', name: 'api_wishlists_add_item', methods: ['POST'])]
    public function addItem(Wishlist $wishlist, Request $request): JsonResponse
    {
        $this->denyAccessUnlessGranted('EDIT', $wishlist);
        
        $data = json_decode($request->getContent(), true);
        $productId = $data['productId'] ?? null;
        $quantity = $data['quantity'] ?? 1;
        $notes = $data['notes'] ?? '';
        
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
        
        // Vérifier si le produit est déjà dans la wishlist
        $existingItem = $this->entityManager->getRepository(WishlistItem::class)
            ->findOneBy([
                'wishlist' => $wishlist,
                'product' => $product,
            ]);
            
        if ($existingItem) {
            // Mettre à jour la quantité si l'article existe déjà
            $existingItem->setQuantity($existingItem->getQuantity() + $quantity);
            $existingItem->setNotes($notes ?: $existingItem->getNotes());
            $this->entityManager->flush();
            
            return $this->json([
                'success' => true,
                'message' => 'Quantité mise à jour dans la wishlist',
                'data' => $this->serializeWishlistItem($existingItem),
            ]);
        }
        
        // Créer un nouvel élément
        $wishlistItem = new WishlistItem();
        $wishlistItem->setWishlist($wishlist);
        $wishlistItem->setProduct($product);
        $wishlistItem->setQuantity($quantity);
        $wishlistItem->setNotes($notes);
        $wishlistItem->setAddedAt(new \DateTimeImmutable());
        
        $errors = $this->validator->validate($wishlistItem);
        if (count($errors) > 0) {
            return $this->json([
                'success' => false,
                'errors' => $this->formatValidationErrors($errors),
            ], 400);
        }
        
        $this->entityManager->persist($wishlistItem);
        $this->entityManager->flush();
        
        return $this->json([
            'success' => true,
            'message' => 'Produit ajouté à la wishlist',
            'data' => $this->serializeWishlistItem($wishlistItem),
        ], 201);
    }

    #[Route('/items/{id}', name: 'api_wishlists_update_item', methods: ['PUT'])]
    public function updateItem(WishlistItem $item, Request $request): JsonResponse
    {
        $this->denyAccessUnlessGranted('EDIT', $item->getWishlist());
        
        $data = json_decode($request->getContent(), true);
        
        if (isset($data['quantity'])) {
            $item->setQuantity((int) $data['quantity']);
        }
        
        if (isset($data['notes'])) {
            $item->setNotes($data['notes']);
        }
        
        if (isset($data['isPurchased'])) {
            $item->setIsPurchased((bool) $data['isPurchased']);
            if ($data['isPurchased']) {
                $item->setPurchasedAt(new \DateTimeImmutable());
            } else {
                $item->setPurchasedAt(null);
            }
        }
        
        $errors = $this->validator->validate($item);
        if (count($errors) > 0) {
            return $this->json([
                'success' => false,
                'errors' => $this->formatValidationErrors($errors),
            ], 400);
        }
        
        $this->entityManager->flush();
        
        return $this->json([
            'success' => true,
            'data' => $this->serializeWishlistItem($item),
        ]);
    }

    #[Route('/items/{id}', name: 'api_wishlists_remove_item', methods: ['DELETE'])]
    public function removeItem(WishlistItem $item): JsonResponse
    {
        $wishlist = $item->getWishlist();
        $this->denyAccessUnlessGranted('EDIT', $wishlist);
        
        $this->entityManager->remove($item);
        $this->entityManager->flush();
        
        return $this->json([
            'success' => true,
            'message' => 'Produit retiré de la wishlist',
        ]);
    }

    #[Route('/default/items', name: 'api_wishlists_default_items', methods: ['GET'])]
    public function getDefaultWishlistItems(): JsonResponse
    {
        $user = $this->security->getUser();
        $wishlist = $this->entityManager->getRepository(Wishlist::class)
            ->findOneBy([
                'user' => $user,
                'isDefault' => true,
            ]);
            
        if (!$wishlist) {
            // Créer une wishlist par défaut si elle n'existe pas
            $wishlist = new Wishlist();
            $wishlist->setUser($user);
            $wishlist->setName('Ma wishlist');
            $wishlist->setIsDefault(true);
            
            $this->entityManager->persist($wishlist);
            $this->entityManager->flush();
        }
        
        return $this->json([
            'success' => true,
            'data' => $this->serializeWishlist($wishlist, true),
        ]);
    }

    private function updateWishlistFromData(Wishlist $wishlist, array $data): void
    {
        if (isset($data['name'])) {
            $wishlist->setName($data['name']);
        }
        
        if (isset($data['description'])) {
            $wishlist->setDescription($data['description']);
        }
        
        if (isset($data['isPrivate'])) {
            $wishlist->setIsPrivate((bool) $data['isPrivate']);
        }
    }

    private function resetDefaultWishlist(User $user): void
    {
        $defaultWishlist = $this->entityManager->getRepository(Wishlist::class)
            ->findOneBy([
                'user' => $user,
                'isDefault' => true,
            ]);
            
        if ($defaultWishlist) {
            $defaultWishlist->setIsDefault(false);
        }
    }

    private function serializeWishlist(Wishlist $wishlist, bool $withItems = false): array
    {
        $data = [
            'id' => $wishlist->getId(),
            'name' => $wishlist->getName(),
            'description' => $wishlist->getDescription(),
            'isDefault' => $wishlist->getIsDefault(),
            'isPrivate' => $wishlist->getIsPrivate(),
            'itemCount' => $wishlist->getItems()->count(),
            'createdAt' => $wishlist->getCreatedAt() ? $wishlist->getCreatedAt()->format('Y-m-d\TH:i:sP') : null,
            'updatedAt' => $wishlist->getUpdatedAt() ? $wishlist->getUpdatedAt()->format('Y-m-d\TH:i:sP') : null,
        ];
        
        if ($withItems) {
            $items = [];
            foreach ($wishlist->getItems() as $item) {
                $items[] = $this->serializeWishlistItem($item);
            }
            $data['items'] = $items;
        }
        
        return $data;
    }
    
    private function serializeWishlistItem(WishlistItem $item): array
    {
        $product = $item->getProduct();
        
        return [
            'id' => $item->getId(),
            'product' => [
                'id' => $product->getId(),
                'name' => $product->getName(),
                'slug' => $product->getSlug(),
                'price' => $product->getPrice(),
                'salePrice' => $product->getSalePrice(),
                'image' => $product->getMainImage(),
                'stockStatus' => $product->getStockStatus(),
                'inStock' => $product->getInStock(),
            ],
            'quantity' => $item->getQuantity(),
            'notes' => $item->getNotes(),
            'isPurchased' => $item->getIsPurchased(),
            'purchasedAt' => $item->getPurchasedAt() ? $item->getPurchasedAt()->format('Y-m-d\TH:i:sP') : null,
            'addedAt' => $item->getAddedAt() ? $item->getAddedAt()->format('Y-m-d\TH:i:sP') : null,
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
