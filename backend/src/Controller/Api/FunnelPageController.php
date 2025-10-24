<?php

namespace App\Controller\Api;

use App\Entity\FunnelPage;
use App\Repository\FunnelPageRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\Serializer\SerializerInterface;
use Symfony\Component\Validator\Validator\ValidatorInterface;

#[Route('/api/funnel-pages')]
class FunnelPageController extends AbstractController
{
    public function __construct(
        private FunnelPageRepository $funnelPageRepository,
        private EntityManagerInterface $entityManager,
        private SerializerInterface $serializer,
        private ValidatorInterface $validator
    ) {}

    #[Route('', name: 'api_funnel_pages_index', methods: ['GET'])]
    public function index(): JsonResponse
    {
        $funnelPages = $this->funnelPageRepository->findAll();
        return $this->json($funnelPages, Response::HTTP_OK, [], ['groups' => ['funnel_page:read']]);
    }

    #[Route('/{id}', name: 'api_funnel_pages_show', methods: ['GET'])]
    public function show(FunnelPage $funnelPage): JsonResponse
    {
        return $this->json($funnelPage, Response::HTTP_OK, [], ['groups' => ['funnel_page:read']]);
    }

    #[Route('', name: 'api_funnel_pages_create', methods: ['POST'])]
    public function create(Request $request): JsonResponse
    {
        $funnelPage = $this->serializer->deserialize($request->getContent(), FunnelPage::class, 'json');
        
        $errors = $this->validator->validate($funnelPage);
        if (count($errors) > 0) {
            return $this->json($errors, Response::HTTP_BAD_REQUEST);
        }

        $this->entityManager->persist($funnelPage);
        $this->entityManager->flush();

        return $this->json($funnelPage, Response::HTTP_CREATED, [], ['groups' => ['funnel_page:read']]);
    }

    #[Route('/{id}', name: 'api_funnel_pages_update', methods: ['PUT'])]
    public function update(Request $request, FunnelPage $funnelPage): JsonResponse
    {
        $this->serializer->deserialize(
            $request->getContent(),
            FunnelPage::class,
            'json',
            ['object_to_populate' => $funnelPage]
        );

        $errors = $this->validator->validate($funnelPage);
        if (count($errors) > 0) {
            return $this->json($errors, Response::HTTP_BAD_REQUEST);
        }

        $this->entityManager->flush();

        return $this->json($funnelPage, Response::HTTP_OK, [], ['groups' => ['funnel_page:read']]);
    }

    #[Route('/{id}', name: 'api_funnel_pages_delete', methods: ['DELETE'])]
    public function delete(FunnelPage $funnelPage): JsonResponse
    {
        $this->entityManager->remove($funnelPage);
        $this->entityManager->flush();

        return $this->json(null, Response::HTTP_NO_CONTENT);
    }
}
