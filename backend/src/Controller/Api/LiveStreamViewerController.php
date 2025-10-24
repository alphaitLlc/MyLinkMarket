<?php

namespace App\Controller\Api;

use App\Entity\LiveStreamViewer;
use App\Repository\LiveStreamViewerRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\Serializer\SerializerInterface;
use Symfony\Component\Validator\Validator\ValidatorInterface;

#[Route('/api/live-stream-viewers')]
class LiveStreamViewerController extends AbstractController
{
    public function __construct(
        private LiveStreamViewerRepository $liveStreamViewerRepository,
        private EntityManagerInterface $entityManager,
        private SerializerInterface $serializer,
        private ValidatorInterface $validator
    ) {}

    #[Route('', name: 'api_live_stream_viewers_index', methods: ['GET'])]
    public function index(): JsonResponse
    {
        $viewers = $this->liveStreamViewerRepository->findAll();
        return $this->json($viewers, Response::HTTP_OK, [], ['groups' => ['live_stream_viewer:read']]);
    }

    #[Route('/{id}', name: 'api_live_stream_viewers_show', methods: ['GET'])]
    public function show(LiveStreamViewer $viewer): JsonResponse
    {
        return $this->json($viewer, Response::HTTP_OK, [], ['groups' => ['live_stream_viewer:read']]);
    }

    #[Route('', name: 'api_live_stream_viewers_create', methods: ['POST'])]
    public function create(Request $request): JsonResponse
    {
        $viewer = $this->serializer->deserialize($request->getContent(), LiveStreamViewer::class, 'json');
        
        $errors = $this->validator->validate($viewer);
        if (count($errors) > 0) {
            return $this->json($errors, Response::HTTP_BAD_REQUEST);
        }

        $this->entityManager->persist($viewer);
        $this->entityManager->flush();

        return $this->json($viewer, Response::HTTP_CREATED, [], ['groups' => ['live_stream_viewer:read']]);
    }

    #[Route('/{id}', name: 'api_live_stream_viewers_update', methods: ['PUT'])]
    public function update(Request $request, LiveStreamViewer $viewer): JsonResponse
    {
        $this->serializer->deserialize(
            $request->getContent(),
            LiveStreamViewer::class,
            'json',
            ['object_to_populate' => $viewer]
        );

        $errors = $this->validator->validate($viewer);
        if (count($errors) > 0) {
            return $this->json($errors, Response::HTTP_BAD_REQUEST);
        }

        $this->entityManager->flush();

        return $this->json($viewer, Response::HTTP_OK, [], ['groups' => ['live_stream_viewer:read']]);
    }

    #[Route('/{id}', name: 'api_live_stream_viewers_delete', methods: ['DELETE'])]
    public function delete(LiveStreamViewer $viewer): JsonResponse
    {
        $this->entityManager->remove($viewer);
        $this->entityManager->flush();

        return $this->json(null, Response::HTTP_NO_CONTENT);
    }
}
