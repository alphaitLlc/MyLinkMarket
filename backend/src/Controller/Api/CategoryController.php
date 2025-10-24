<?php

namespace App\Controller\Api;

use App\Entity\Category;
use App\Entity\Product;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Annotation\Route;
use Knp\Component\Pager\PaginatorInterface;
use Symfony\Component\Validator\Validator\ValidatorInterface;

#[Route('/api/categories')]
class CategoryController extends AbstractController
{
    private EntityManagerInterface $entityManager;
    private ValidatorInterface $validator;

    public function __construct(EntityManagerInterface $entityManager, ValidatorInterface $validator)
    {
        $this->entityManager = $entityManager;
        $this->validator = $validator;
    }

    #[Route('', name: 'api_categories_list', methods: ['GET'])]
    public function index(Request $request): JsonResponse
    {
        $queryBuilder = $this->entityManager->createQueryBuilder()
            ->select('c')
            ->from(Category::class, 'c')
            ->where('c.parent IS NULL')
            ->orderBy('c.name', 'ASC');

        $categories = $queryBuilder->getQuery()->getResult();
        
        $data = [];
        foreach ($categories as $category) {
            $data[] = $this->serializeCategory($category);
        }

        return $this->json([
            'success' => true,
            'data' => $data
        ]);
    }

    #[Route('/{id}', name: 'api_categories_show', methods: ['GET'])]
    public function show(Category $category): JsonResponse
    {
        return $this->json([
            'success' => true,
            'data' => $this->serializeCategory($category, true)
        ]);
    }

    #[Route('', name: 'api_categories_create', methods: ['POST'])]
    public function create(Request $request): JsonResponse
    {
        $this->denyAccessUnlessGranted('ROLE_ADMIN');

        $data = json_decode($request->getContent(), true);
        
        $category = new Category();
        $category->setName($data['name'] ?? '');
        $category->setDescription($data['description'] ?? null);
        $category->setIsActive($data['isActive'] ?? true);

        if (isset($data['parentId'])) {
            $parent = $this->entityManager->getRepository(Category::class)->find($data['parentId']);
            if ($parent) {
                $category->setParent($parent);
            }
        }

        $errors = $this->validator->validate($category);
        if (count($errors) > 0) {
            $errorMessages = [];
            foreach ($errors as $error) {
                $errorMessages[$error->getPropertyPath()] = $error->getMessage();
            }
            
            return $this->json([
                'success' => false,
                'errors' => $errorMessages
            ], 400);
        }

        $this->entityManager->persist($category);
        $this->entityManager->flush();

        return $this->json([
            'success' => true,
            'data' => $this->serializeCategory($category)
        ], 201);
    }

    #[Route('/{id}', name: 'api_categories_update', methods: ['PUT'])]
    public function update(Category $category, Request $request): JsonResponse
    {
        $this->denyAccessUnlessGranted('ROLE_ADMIN');

        $data = json_decode($request->getContent(), true);

        if (isset($data['name'])) {
            $category->setName($data['name']);
        }
        
        if (array_key_exists('description', $data)) {
            $category->setDescription($data['description']);
        }
        
        if (array_key_exists('isActive', $data)) {
            $category->setIsActive($data['isActive']);
        }

        if (isset($data['parentId'])) {
            $parent = $this->entityManager->getRepository(Category::class)->find($data['parentId']);
            $category->setParent($parent);
        }

        $errors = $this->validator->validate($category);
        if (count($errors) > 0) {
            $errorMessages = [];
            foreach ($errors as $error) {
                $errorMessages[$error->getPropertyPath()] = $error->getMessage();
            }
            
            return $this->json([
                'success' => false,
                'errors' => $errorMessages
            ], 400);
        }

        $this->entityManager->flush();

        return $this->json([
            'success' => true,
            'data' => $this->serializeCategory($category)
        ]);
    }

    #[Route('/{id}', name: 'api_categories_delete', methods: ['DELETE'])]
    public function delete(Category $category): JsonResponse
    {
        $this->denyAccessUnlessGranted('ROLE_ADMIN');

        // Vérifier si la catégorie a des produits ou des sous-catégories
        $hasProducts = $this->entityManager->createQueryBuilder()
            ->select('COUNT(p.id)')
            ->from(Product::class, 'p')
            ->where('p.category = :category')
            ->setParameter('category', $category)
            ->getQuery()
            ->getSingleScalarResult() > 0;

        $hasChildren = $category->getChildren()->count() > 0;

        if ($hasProducts || $hasChildren) {
            return $this->json([
                'success' => false,
                'message' => 'Cannot delete category that has products or subcategories'
            ], 400);
        }

        $this->entityManager->remove($category);
        $this->entityManager->flush();

        return $this->json([
            'success' => true,
            'message' => 'Category deleted successfully'
        ]);
    }

    private function serializeCategory(Category $category, bool $includeChildren = false): array
    {
        $data = [
            'id' => $category->getId(),
            'name' => $category->getName(),
            'slug' => $category->getSlug(),
            'description' => $category->getDescription(),
            'isActive' => $category->isActive(),
            'parentId' => $category->getParent() ? $category->getParent()->getId() : null,
            'createdAt' => $category->getCreatedAt() ? $category->getCreatedAt()->format('c') : null,
            'updatedAt' => $category->getUpdatedAt() ? $category->getUpdatedAt()->format('c') : null,
        ];

        if ($includeChildren) {
            $data['children'] = [];
            foreach ($category->getChildren() as $child) {
                $data['children'][] = $this->serializeCategory($child, false);
            }

            $data['productsCount'] = $this->entityManager->createQueryBuilder()
                ->select('COUNT(p.id)')
                ->from(Product::class, 'p')
                ->where('p.category = :category')
                ->setParameter('category', $category)
                ->getQuery()
                ->getSingleScalarResult();
        }

        return $data;
    }
}
