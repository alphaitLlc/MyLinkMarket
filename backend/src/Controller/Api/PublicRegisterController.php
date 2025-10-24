<?php

namespace App\Controller\Api;

use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Lexik\Bundle\JWTAuthenticationBundle\Services\JWTTokenManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\Validator\Validator\ValidatorInterface;

#[Route('/api')]
class PublicRegisterController extends AbstractController
{
    public function __construct(
        private readonly EntityManagerInterface $entityManager,
        private readonly UserPasswordHasherInterface $passwordHasher,
        private readonly JWTTokenManagerInterface $jwtManager,
        private readonly ValidatorInterface $validator,
    ) {}

    #[Route('/register', name: 'api_register', methods: ['POST'])]
    public function register(Request $request): JsonResponse
    {
        $data = json_decode($request->getContent(), true) ?? [];

        // Champs requis
        if (empty($data['email']) || empty($data['password']) || empty($data['name'])) {
            return $this->json([
                'success' => false,
                'message' => 'Champs requis manquants: email, password, name',
            ], 400);
        }

        // Unicité email
        $existing = $this->entityManager->getRepository(User::class)->findOneBy(['email' => $data['email']]);
        if ($existing) {
            return $this->json([
                'success' => false,
                'message' => 'Un utilisateur avec cet email existe déjà',
            ], 400);
        }

        // Création utilisateur
        $user = new User();
        $user->setEmail($data['email']);
        $user->setName((string)$data['name']);
        $user->setPhone($data['phone'] ?? null);
        $user->setRoles([User::ROLE_CUSTOMER]);
        $user->setIsActive(true);

        // Hash mot de passe
        $user->setPassword(
            $this->passwordHasher->hashPassword($user, (string)$data['password'])
        );

        // Validation
        $errors = $this->validator->validate($user);
        if (count($errors) > 0) {
            $errorMessages = [];
            foreach ($errors as $error) {
                $errorMessages[$error->getPropertyPath()] = $error->getMessage();
            }
            return $this->json([
                'success' => false,
                'message' => 'Validation error',
                'errors' => $errorMessages,
            ], 400);
        }

        // Persist
        $this->entityManager->persist($user);
        $this->entityManager->flush();

        // JWT auto-login
        $token = $this->jwtManager->create($user);

        return $this->json([
            'success' => true,
            'token' => $token,
            'user' => [
                'id' => $user->getId(),
                'email' => $user->getEmail(),
                'name' => $user->getName(),
                'phone' => $user->getPhone(),
                'roles' => $user->getRoles(),
            ],
        ], 201);
    }
}
