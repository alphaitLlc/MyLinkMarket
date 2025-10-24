<?php

namespace App\Controller\Api;

use App\Entity\OrderItem;
use App\Repository\OrderItemRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\Serializer\SerializerInterface;
use Symfony\Component\Validator\Validator\ValidatorInterface;

#[Route('/api/order-items')]
class OrderItemController extends AbstractController
{
    public function __construct(
        private OrderItemRepository $orderItemRepository,
        private EntityManagerInterface $entityManager,
        private SerializerInterface $serializer,
        private ValidatorInterface $validator
    ) {}

    #[Route('', name: 'api_order_items_index', methods: ['GET'])]
    public function index(): JsonResponse
    {
        $orderItems = $this->orderItemRepository->findAll();
        return $this->json($orderItems, Response::HTTP_OK, [], ['groups' => ['order_item:read']]);
    }

    #[Route('/{id}', name: 'api_order_items_show', methods: ['GET'])]
    public function show(OrderItem $orderItem): JsonResponse
    {
        return $this->json($orderItem, Response::HTTP_OK, [], ['groups' => ['order_item:read']]);
    }

    #[Route('', name: 'api_order_items_create', methods: ['POST'])]
    public function create(Request $request): JsonResponse
    {
        $orderItem = $this->serializer->deserialize($request->getContent(), OrderItem::class, 'json');
        
        $errors = $this->validator->validate($orderItem);
        if (count($errors) > 0) {
            return $this->json($errors, Response::HTTP_BAD_REQUEST);
        }

        $this->entityManager->persist($orderItem);
        $this->entityManager->flush();

        return $this->json($orderItem, Response::HTTP_CREATED, [], ['groups' => ['order_item:read']]);
    }

    #[Route('/{id}', name: 'api_order_items_update', methods: ['PUT'])]
    public function update(Request $request, OrderItem $orderItem): JsonResponse
    {
        $this->serializer->deserialize(
            $request->getContent(),
            OrderItem::class,
            'json',
            ['object_to_populate' => $orderItem]
        );

        $errors = $this->validator->validate($orderItem);
        if (count($errors) > 0) {
            return $this->json($errors, Response::HTTP_BAD_REQUEST);
        }

        $this->entityManager->flush();

        return $this->json($orderItem, Response::HTTP_OK, [], ['groups' => ['order_item:read']]);
    }

    #[Route('/{id}', name: 'api_order_items_delete', methods: ['DELETE'])]
    public function delete(OrderItem $orderItem): JsonResponse
    {
        $this->entityManager->remove($orderItem);
        $this->entityManager->flush();

        return $this->json(null, Response::HTTP_NO_CONTENT);
    }
}
