<?php

namespace App\Controller\Api;

use App\Entity\Subscription;
use App\Repository\SubscriptionRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\Serializer\SerializerInterface;
use Symfony\Component\Validator\Validator\ValidatorInterface;

#[Route('/api/subscriptions')]
class SubscriptionController extends AbstractController
{
    public function __construct(
        private SubscriptionRepository $subscriptionRepository,
        private EntityManagerInterface $entityManager,
        private SerializerInterface $serializer,
        private ValidatorInterface $validator
    ) {}

    #[Route('', name: 'api_subscriptions_index', methods: ['GET'])]
    public function index(): JsonResponse
    {
        $subscriptions = $this->subscriptionRepository->findAll();
        return $this->json($subscriptions, Response::HTTP_OK, [], ['groups' => ['subscription:read']]);
    }

    #[Route('/{id}', name: 'api_subscriptions_show', methods: ['GET'])]
    public function show(Subscription $subscription): JsonResponse
    {
        return $this->json($subscription, Response::HTTP_OK, [], ['groups' => ['subscription:read']]);
    }

    #[Route('', name: 'api_subscriptions_create', methods: ['POST'])]
    public function create(Request $request): JsonResponse
    {
        $subscription = $this->serializer->deserialize($request->getContent(), Subscription::class, 'json');
        
        $errors = $this->validator->validate($subscription);
        if (count($errors) > 0) {
            return $this->json($errors, Response::HTTP_BAD_REQUEST);
        }

        $this->entityManager->persist($subscription);
        $this->entityManager->flush();

        return $this->json($subscription, Response::HTTP_CREATED, [], ['groups' => ['subscription:read']]);
    }

    #[Route('/{id}', name: 'api_subscriptions_update', methods: ['PUT'])]
    public function update(Request $request, Subscription $subscription): JsonResponse
    {
        $this->serializer->deserialize(
            $request->getContent(),
            Subscription::class,
            'json',
            ['object_to_populate' => $subscription]
        );

        $errors = $this->validator->validate($subscription);
        if (count($errors) > 0) {
            return $this->json($errors, Response::HTTP_BAD_REQUEST);
        }

        $this->entityManager->flush();

        return $this->json($subscription, Response::HTTP_OK, [], ['groups' => ['subscription:read']]);
    }

    #[Route('/{id}', name: 'api_subscriptions_delete', methods: ['DELETE'])]
    public function delete(Subscription $subscription): JsonResponse
    {
        $this->entityManager->remove($subscription);
        $this->entityManager->flush();

        return $this->json(null, Response::HTTP_NO_CONTENT);
    }
}
