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

#[Route('/api/auth')]
class AuthController extends AbstractController
{
    private EntityManagerInterface $entityManager;
    private UserPasswordHasherInterface $passwordHasher;
    private JWTTokenManagerInterface $jwtManager;
    private ValidatorInterface $validator;

    public function __construct(
        EntityManagerInterface $entityManager,
        UserPasswordHasherInterface $passwordHasher,
        JWTTokenManagerInterface $jwtManager,
        ValidatorInterface $validator
    ) {
        $this->entityManager = $entityManager;
        $this->passwordHasher = $passwordHasher;
        $this->jwtManager = $jwtManager;
        $this->validator = $validator;
    }

    #[Route('/login', name: 'api_auth_login')]
    public function login(Request $request): JsonResponse
    {
        // Support both JSON and form-encoded payloads
        $payload = [];
        if (0 === strpos($request->headers->get('Content-Type', ''), 'application/json')) {
            $payload = json_decode($request->getContent(), true) ?? [];
        } else {
            $payload = $request->request->all();
        }

        // Accept either 'email' or '_username' for compatibility with form_login style
        $email = isset($payload['email']) ? $payload['email'] : ($payload['_username'] ?? '');
        $password = $payload['password'] ?? ($payload['_password'] ?? '');

        // Normalize
        $email = is_string($email) ? trim($email) : '';
        $password = is_string($password) ? trim($password) : '';

        // Vérifier si l'email est valide
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return $this->json([
                'success' => false,
                'message' => 'Format d\'email invalide',
            ], 400);
        }
        
        $user = $this->entityManager->getRepository(User::class)->findOneBy(['email' => $email]);

        if (!$user || !$this->passwordHasher->isPasswordValid($user, $password)) {
            return $this->json([
                'success' => false,
                'message' => 'Email ou mot de passe incorrect',
            ], 401);
        }

        // Bloquer la connexion si le compte est inactif
        if (!$user->isActive()) {
            return $this->json([
                'success' => false,
                'message' => 'Votre compte est désactivé. Veuillez contacter le support.',
            ], 403);
        }

        // Générer le token JWT
        $token = $this->jwtManager->create($user);

        $response = [
            'success' => true,
            'token' => $token,
            'user' => [
                'id' => $user->getId(),
                'email' => $user->getEmail(),
                'name' => $user->getName(),
                'roles' => $user->getRoles(),
                'isActive' => $user->isActive(),
            ],
        ];

        return $this->json($response, 200, [], ['groups' => ['user:read']]);
    }

    #[Route('/register', name: 'api_auth_register', methods: ['POST'])]
    public function register(Request $request): JsonResponse
    {
        $data = json_decode($request->getContent(), true) ?? [];

        // Vérifier si l'utilisateur existe déjà
        $existingUser = null;
        if (!empty($data['email'])) {
            $existingUser = $this->entityManager->getRepository(User::class)
                ->findOneBy(['email' => $data['email']]);
        }

        if ($existingUser) {
            return $this->json([
                'success' => false,
                'message' => 'Un utilisateur avec cet email existe déjà',
            ], 400);
        }

        // Créer un nouvel utilisateur
        // Validation minimale des champs requis
        if (empty($data['email']) || empty($data['password']) || empty($data['name'])) {
            return $this->json([
                'success' => false,
                'message' => 'Champs requis manquants: email, password, name',
            ], 400);
        }

        $user = new User();
        $user->setEmail($data['email']);
        $user->setPhone($data['phone'] ?? null);
        $user->setName($data['name']);
        $user->setRoles(['ROLE_CUSTOMER']); // Rôle par défaut
        $user->setIsActive(true);
        
        // Hasher le mot de passe
        $hashedPassword = $this->passwordHasher->hashPassword($user, (string)$data['password']);
        $user->setPassword($hashedPassword);

        // Valider l'entité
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

        // Enregistrer l'utilisateur
        $this->entityManager->persist($user);
        $this->entityManager->flush();

        // Générer le token JWT
        $token = $this->jwtManager->create($user);

        return $this->json([
            'success' => true,
            'token' => $token,
            'user' => [
                'id' => $user->getId(),
                'email' => $user->getEmail(),
                'phone' => $user->getPhone(),
                'name' => $user->getName(),
                'roles' => $user->getRoles(),
            ],
        ], 201);
    }

    #[Route('/me', name: 'api_auth_me', methods: ['GET'])]
    public function me(): JsonResponse
    {
        $user = $this->getUser();
        
        if (!$user) {
            return $this->json([
                'success' => false,
                'message' => 'Non authentifié',
            ], 401);
        }

        return $this->json([
            'success' => true,
            'user' => [
                'id' => $user->getId(),
                'email' => $user->getEmail(),
                'phone' => $user->getPhone(),
                'firstName' => $user->getFirstName(),
                'lastName' => $user->getLastName(),
                'roles' => $user->getRoles(),
            ],
        ]);
    }

    #[Route('/refresh-token', name: 'api_auth_refresh_token', methods: ['POST'])]
    public function refreshToken(): JsonResponse
    {
        // Le rafraîchissement du token est géré automatiquement par le bundle JWT
        // Cette route est protégée par le refresh_jwt authenticator
        $user = $this->getUser();
        
        return $this->json([
            'success' => true,
            'token' => $this->jwtManager->create($user),
        ]);
    }
}
