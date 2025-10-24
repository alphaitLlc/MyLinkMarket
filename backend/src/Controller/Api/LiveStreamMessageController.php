<?php

namespace App\Controller\Api;

use App\Entity\LiveStreamMessage;
use App\Repository\LiveStreamMessageRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\Serializer\SerializerInterface;
use Symfony\Component\Validator\Validator\ValidatorInterface;

#[Route('/api/live-stream-messages')]
class LiveStreamMessageController extends AbstractController
{
    public function __construct(
        private LiveStreamMessageRepository $liveStreamMessageRepository,
        private EntityManagerInterface $entityManager,
        private SerializerInterface $serializer,
        private ValidatorInterface $validator
    ) {}

    #[Route('', name: 'api_live_stream_messages_index', methods: ['GET'])]
    public function index(): JsonResponse
    {
        $messages = $this->liveStreamMessageRepository->findAll();
        return $this->json($messages, Response::HTTP_OK, [], ['groups' => ['live_stream_message:read']]);
    }

    #[Route('/{id}', name: 'api_live_stream_messages_show', methods: ['GET'])]
    public function show(LiveStreamMessage $message): JsonResponse
    {
        return $this->json($message, Response::HTTP_OK, [], ['groups' => ['live_stream_message:read']]);
    }

    #[Route('', name: 'api_live_stream_messages_create', methods: ['POST'])]
    public function create(Request $request): JsonResponse
    {
        $message = $this->serializer->deserialize($request->getContent(), LiveStreamMessage::class, 'json');
        
        $errors = $this->validator->validate($message);
        if (count($errors) > 0) {
            return $this->json($errors, Response::HTTP_BAD_REQUEST);
        }

        $this->entityManager->persist($message);
        $this->entityManager->flush();

        return $this->json($message, Response::HTTP_CREATED, [], ['groups' => ['live_stream_message:read']]);
    }

    #[Route('/{id}', name: 'api_live_stream_messages_update', methods: ['PUT'])]
    public function update(Request $request, LiveStreamMessage $message): JsonResponse
    {
        $this->serializer->deserialize(
            $request->getContent(),
            LiveStreamMessage::class,
            'json',
            ['object_to_populate' => $message]
        );

        $errors = $this->validator->validate($message);
        if (count($errors) > 0) {
            return $this->json($errors, Response::HTTP_BAD_REQUEST);
        }

        $this->entityManager->flush();

        return $this->json($message, Response::HTTP_OK, [], ['groups' => ['live_stream_message:read']]);
    }

    #[Route('/{id}', name: 'api_live_stream_messages_delete', methods: ['DELETE'])]
    public function delete(LiveStreamMessage $message): JsonResponse
    {
        $this->entityManager->remove($message);
        $this->entityManager->flush();

        return $this->json(null, Response::HTTP_NO_CONTENT);
    }
}
