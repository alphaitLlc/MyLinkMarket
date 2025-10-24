<?php

namespace App\Controller\Api;

use App\Entity\Funnel;
use App\Entity\FunnelPage;
use App\Entity\Product;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\Validator\Validator\ValidatorInterface;

#[Route('/api/funnels')]
class FunnelController extends AbstractController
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

    #[Route('', name: 'api_funnels_list', methods: ['GET'])]
    public function index(Request $request): JsonResponse
    {
        $user = $this->security->getUser();
        $page = $request->query->getInt('page', 1);
        $limit = $request->query->getInt('limit', 10);
        $status = $request->query->get('status');
        $search = $request->query->get('search');

        $queryBuilder = $this->entityManager->createQueryBuilder()
            ->select('f')
            ->from(Funnel::class, 'f')
            ->where('f.user = :user')
            ->setParameter('user', $user)
            ->orderBy('f.updatedAt', 'DESC');

        if ($status) {
            $queryBuilder->andWhere('f.status = :status')
                ->setParameter('status', $status);
        }

        if ($search) {
            $queryBuilder->andWhere('f.name LIKE :search OR f.description LIKE :search')
                ->setParameter('search', '%' . $search . '%');
        }

        $total = (clone $queryBuilder)->select('COUNT(f.id)')->getQuery()->getSingleScalarResult();
        
        $funnels = $queryBuilder->setFirstResult(($page - 1) * $limit)
            ->setMaxResults($limit)
            ->getQuery()
            ->getResult();

        return $this->json([
            'success' => true,
            'data' => array_map([$this, 'serializeFunnel'], $funnels),
            'meta' => [
                'total' => (int) $total,
                'page' => $page,
                'limit' => $limit,
                'pages' => ceil($total / $limit),
            ],
        ]);
    }

    #[Route('/{id}', name: 'api_funnels_show', methods: ['GET'])]
    public function show(Funnel $funnel): JsonResponse
    {
        $this->denyAccessUnlessGranted('VIEW', $funnel);
        
        return $this->json([
            'success' => true,
            'data' => $this->serializeFunnel($funnel, true),
        ]);
    }

    #[Route('', name: 'api_funnels_create', methods: ['POST'])]
    public function create(Request $request): JsonResponse
    {
        $user = $this->security->getUser();
        $data = json_decode($request->getContent(), true);
        
        $funnel = new Funnel();
        $funnel->setUser($user);
        $funnel->setName($data['name'] ?? 'Nouvel entonnoir');
        $funnel->setDescription($data['description'] ?? '');
        $funnel->setStatus('draft');
        $funnel->setCreatedAt(new \DateTimeImmutable());
        $funnel->setUpdatedAt(new \DateTimeImmutable());
        
        if (isset($data['product_id'])) {
            $product = $this->entityManager->getRepository(Product::class)->find($data['product_id']);
            if ($product) {
                $funnel->setProduct($product);
            }
        }
        
        $errors = $this->validator->validate($funnel);
        if (count($errors) > 0) {
            return $this->json([
                'success' => false,
                'errors' => $this->formatValidationErrors($errors),
            ], 400);
        }
        
        $this->entityManager->persist($funnel);
        $this->entityManager->flush();
        
        return $this->json([
            'success' => true,
            'data' => $this->serializeFunnel($funnel, true),
        ], 201);
    }

    #[Route('/{id}', name: 'api_funnels_update', methods: ['PUT'])]
    public function update(Funnel $funnel, Request $request): JsonResponse
    {
        $this->denyAccessUnlessGranted('EDIT', $funnel);
        
        $data = json_decode($request->getContent(), true);
        
        if (isset($data['name'])) {
            $funnel->setName($data['name']);
        }
        
        if (isset($data['description'])) {
            $funnel->setDescription($data['description']);
        }
        
        if (isset($data['status'])) {
            $funnel->setStatus($data['status']);
        }
        
        if (isset($data['settings'])) {
            $funnel->setSettings($data['settings']);
        }
        
        if (isset($data['product_id'])) {
            if ($data['product_id'] === null) {
                $funnel->setProduct(null);
            } else {
                $product = $this->entityManager->getRepository(Product::class)->find($data['product_id']);
                if ($product) {
                    $funnel->setProduct($product);
                }
            }
        }
        
        $funnel->setUpdatedAt(new \DateTimeImmutable());
        
        $errors = $this->validator->validate($funnel);
        if (count($errors) > 0) {
            return $this->json([
                'success' => false,
                'errors' => $this->formatValidationErrors($errors),
            ], 400);
        }
        
        $this->entityManager->flush();
        
        return $this->json([
            'success' => true,
            'data' => $this->serializeFunnel($funnel, true),
        ]);
    }

    #[Route('/{id}', name: 'api_funnels_delete', methods: ['DELETE'])]
    public function delete(Funnel $funnel): JsonResponse
    {
        $this->denyAccessUnlessGranted('DELETE', $funnel);
        
        $this->entityManager->remove($funnel);
        $this->entityManager->flush();
        
        return $this->json([
            'success' => true,
            'message' => 'Entonnoir supprimé avec succès',
        ]);
    }

    #[Route('/{id}/duplicate', name: 'api_funnels_duplicate', methods: ['POST'])]
    public function duplicate(Funnel $originalFunnel): JsonResponse
    {
        $this->denyAccessUnlessGranted('EDIT', $originalFunnel);
        
        // Cloner l'entonnoir
        $newFunnel = clone $originalFunnel;
        $newFunnel->setName($originalFunnel->getName() . ' (Copie)');
        $newFunnel->setStatus('draft');
        $newFunnel->setCreatedAt(new \DateTimeImmutable());
        $newFunnel->setUpdatedAt(new \DateTimeImmutable());
        
        $this->entityManager->persist($newFunnel);
        
        // Cloner les pages de l'entonnoir
        foreach ($originalFunnel->getPages() as $originalPage) {
            $newPage = clone $originalPage;
            $newPage->setFunnel($newFunnel);
            $newFunnel->addPage($newPage);
            $this->entityManager->persist($newPage);
        }
        
        $this->entityManager->flush();
        
        return $this->json([
            'success' => true,
            'data' => $this->serializeFunnel($newFunnel, true),
            'message' => 'Entonnoir dupliqué avec succès',
        ], 201);
    }

    #[Route('/{id}/pages', name: 'api_funnels_pages_list', methods: ['GET'])]
    public function listPages(Funnel $funnel): JsonResponse
    {
        $this->denyAccessUnlessGranted('VIEW', $funnel);
        
        $pages = $funnel->getPages();
        
        return $this->json([
            'success' => true,
            'data' => array_map([$this, 'serializePage'], $pages->toArray()),
        ]);
    }

    #[Route('/{id}/pages', name: 'api_funnels_pages_create', methods: ['POST'])]
    public function createPage(Funnel $funnel, Request $request): JsonResponse
    {
        $this->denyAccessUnlessGranted('EDIT', $funnel);
        
        $data = json_decode($request->getContent(), true);
        
        $page = new FunnelPage();
        $page->setFunnel($funnel);
        $page->setTitle($data['title'] ?? 'Nouvelle page');
        $page->setSlug($data['slug'] ?? $this->generateSlug($data['title'] ?? 'nouvelle-page'));
        $page->setContent($data['content'] ?? []);
        $page->setMetaTitle($data['meta_title'] ?? null);
        $page->setMetaDescription($data['meta_description'] ?? null);
        $page->setIsIndex($data['is_index'] ?? false);
        $page->setIsActive($data['is_active'] ?? true);
        $page->setCreatedAt(new \DateTimeImmutable());
        $page->setUpdatedAt(new \DateTimeImmutable());
        
        if (isset($data['parent_id'])) {
            $parent = $this->entityManager->getRepository(FunnelPage::class)->find($data['parent_id']);
            if ($parent && $parent->getFunnel() === $funnel) {
                $page->setParent($parent);
            }
        }
        
        $errors = $this->validator->validate($page);
        if (count($errors) > 0) {
            return $this->json([
                'success' => false,
                'errors' => $this->formatValidationErrors($errors),
            ], 400);
        }
        
        $this->entityManager->persist($page);
        $this->entityManager->flush();
        
        return $this->json([
            'success' => true,
            'data' => $this->serializePage($page),
        ], 201);
    }

    #[Route('/{id}/stats', name: 'api_funnels_stats', methods: ['GET'])]
    public function getStats(Funnel $funnel): JsonResponse
    {
        $this->denyAccessUnlessGranted('VIEW', $funnel);
        
        // Récupérer les statistiques de base
        $totalVisitors = 0;
        $totalConversions = 0;
        $conversionRate = 0;
        $totalRevenue = 0;
        $averageOrderValue = 0;
        
        // Ici, vous pourriez ajouter la logique pour récupérer les statistiques réelles
        // depuis votre service d'analyse ou votre base de données
        
        return $this->json([
            'success' => true,
            'data' => [
                'total_visitors' => $totalVisitors,
                'total_conversions' => $totalConversions,
                'conversion_rate' => $conversionRate,
                'total_revenue' => $totalRevenue,
                'average_order_value' => $averageOrderValue,
                'pages' => array_map(function($page) {
                    return [
                        'id' => $page->getId(),
                        'title' => $page->getTitle(),
                        'visitors' => 0, // À implémenter
                        'conversions' => 0, // À implémenter
                        'conversion_rate' => 0, // À implémenter
                    ];
                }, $funnel->getPages()->toArray()),
            ],
        ]);
    }

    private function serializeFunnel(Funnel $funnel, bool $detailed = false): array
    {
        $data = [
            'id' => $funnel->getId(),
            'name' => $funnel->getName(),
            'description' => $funnel->getDescription(),
            'status' => $funnel->getStatus(),
            'created_at' => $funnel->getCreatedAt() ? $funnel->getCreatedAt()->format('Y-m-d\TH:i:sP') : null,
            'updated_at' => $funnel->getUpdatedAt() ? $funnel->getUpdatedAt()->format('Y-m-d\TH:i:sP') : null,
        ];
        
        if ($funnel->getProduct()) {
            $data['product'] = [
                'id' => $funnel->getProduct()->getId(),
                'name' => $funnel->getProduct()->getName(),
                'price' => $funnel->getProduct()->getPrice(),
                'sale_price' => $funnel->getProduct()->getSalePrice(),
                'image' => $funnel->getProduct()->getMainImage(),
            ];
        }
        
        if ($detailed) {
            $data['settings'] = $funnel->getSettings() ?? [];
            $data['pages'] = array_map([$this, 'serializePage'], $funnel->getPages()->toArray());
        }
        
        return $data;
    }
    
    private function serializePage(FunnelPage $page): array
    {
        return [
            'id' => $page->getId(),
            'title' => $page->getTitle(),
            'slug' => $page->getSlug(),
            'meta_title' => $page->getMetaTitle(),
            'meta_description' => $page->getMetaDescription(),
            'is_index' => $page->isIndex(),
            'is_active' => $page->isActive(),
            'content' => $page->getContent(),
            'parent_id' => $page->getParent() ? $page->getParent()->getId() : null,
            'created_at' => $page->getCreatedAt() ? $page->getCreatedAt()->format('Y-m-d\TH:i:sP') : null,
            'updated_at' => $page->getUpdatedAt() ? $page->getUpdatedAt()->format('Y-m-d\TH:i:sP') : null,
        ];
    }
    
    private function generateSlug(string $text): string
    {
        // Remplace les caractères spéciaux et les espaces par des tirets
        $slug = preg_replace('~[^\pL\d]+~u', '-', $text);
        // Supprime les caractères non alphanumériques
        $slug = preg_replace('~[^-\w]+~', '', $slug);
        // Supprime les tirets en début et fin de chaîne
        $slug = trim($slug, '-');
        // Met en minuscules
        $slug = strtolower($slug);
        // Si le slug est vide après le nettoyage, on génère un slug aléatoire
        if (empty($slug)) {
            $slug = 'page-' . substr(md5(uniqid()), 0, 8);
        }
        
        return $slug;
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
