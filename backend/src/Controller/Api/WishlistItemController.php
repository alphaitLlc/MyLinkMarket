<?php

namespace App\Controller\Api;

use App\Entity\WishlistItem;
use App\Repository\WishlistItemRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\Serializer\SerializerInterface;
use Symfony\Component\Validator\Validator\ValidatorInterface;

#[Route('/api/wishlist-items')]
class WishlistItemController extends AbstractController
{
    public function __construct(
        private WishlistItemRepository $wishlistItemRepository,
        private EntityManagerInterface $entityManager,
        private SerializerInterface $serializer,
        private ValidatorInterface $validator
    ) {}

    #[Route('', name: 'api_wishlist_items_index', methods: ['GET'])]
    public function index(): JsonResponse
    {
        $wishlistItems = $this->wishlistItemRepository->findAll();
        return $this->json($wishlistItems, Response::HTTP_OK, [], ['groups' => ['wishlist_item:read']]);
    }

    #[Route('/{id}', name: 'api_wishlist_items_show', methods: ['GET'])]
    public function show(WishlistItem $wishlistItem): JsonResponse
    {
        return $this->json($wishlistItem, Response::HTTP_OK, [], ['groups' => ['wishlist_item:read']]);
    }

    #[Route('', name: 'api_wishlist_items_create', methods: ['POST'])]
    public function create(Request $request): JsonResponse
    {
        $wishlistItem = $this->serializer->deserialize($request->getContent(), WishlistItem::class, 'json');
        
        $errors = $this->validator->validate($wishlistItem);
        if (count($errors) > 0) {
            return $this->json($errors, Response::HTTP_BAD_REQUEST);
        }

        $this->entityManager->persist($wishlistItem);
        $this->entityManager->flush();

        return $this->json($wishlistItem, Response::HTTP_CREATED, [], ['groups' => ['wishlist_item:read']]);
    }

    #[Route('/{id}', name: 'api_wishlist_items_update', methods: ['PUT'])]
    public function update(Request $request, WishlistItem $wishlistItem): JsonResponse
    {
        $this->serializer->deserialize(
            $request->getContent(),
            WishlistItem::class,
            'json',
            ['object_to_populate' => $wishlistItem]
        );

        $errors = $this->validator->validate($wishlistItem);
        if (count($errors) > 0) {
            return $this->json($errors, Response::HTTP_BAD_REQUEST);
        }

        $this->entityManager->flush();

        return $this->json($wishlistItem, Response::HTTP_OK, [], ['groups' => ['wishlist_item:read']]);
    }

    #[Route('/{id}', name: 'api_wishlist_items_delete', methods: ['DELETE'])]
    public function delete(WishlistItem $wishlistItem): JsonResponse
    {
        $this->entityManager->remove($wishlistItem);
        $this->entityManager->flush();

        return $this->json(null, Response::HTTP_NO_CONTENT);
    }
}
