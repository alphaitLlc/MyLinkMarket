<?php

namespace App\Controller\Api;

use App\Entity\User;
use App\Entity\Address;
use App\Entity\UserSettings;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\Validator\Validator\ValidatorInterface;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

#[Route('/api/user')]
class UserController extends AbstractController
{
    private EntityManagerInterface $entityManager;
    private Security $security;
    private ValidatorInterface $validator;
    private UserPasswordHasherInterface $passwordHasher;

    public function __construct(
        EntityManagerInterface $entityManager,
        Security $security,
        ValidatorInterface $validator,
        UserPasswordHasherInterface $passwordHasher
    ) {
        $this->entityManager = $entityManager;
        $this->security = $security;
        $this->validator = $validator;
        $this->passwordHasher = $passwordHasher;
    }

    #[Route('/profile', name: 'api_user_profile', methods: ['GET'])]
    public function getProfile(): JsonResponse
    {
        $user = $this->security->getUser();
        
        if (!$user) {
            return $this->json([
                'success' => false,
                'message' => 'User not authenticated',
            ], 401);
        }

        return $this->json([
            'success' => true,
            'data' => $this->serializeUser($user),
        ]);
    }

    #[Route('/profile', name: 'api_user_update_profile', methods: ['PUT'])]
    public function updateProfile(Request $request): JsonResponse
    {
        $user = $this->security->getUser();
        
        if (!$user) {
            return $this->json([
                'success' => false,
                'message' => 'User not authenticated',
            ], 401);
        }

        $data = json_decode($request->getContent(), true);

        // Mettre à jour les champs de base
        if (isset($data['firstName'])) {
            $user->setFirstName($data['firstName']);
        }
        
        if (isset($data['lastName'])) {
            $user->setLastName($data['lastName']);
        }
        
        if (isset($data['phone'])) {
            $user->setPhone($data['phone']);
        }
        
        if (isset($data['dateOfBirth'])) {
            try {
                $dateOfBirth = new \DateTime($data['dateOfBirth']);
                $user->setDateOfBirth($dateOfBirth);
            } catch (\Exception $e) {
                return $this->json([
                    'success' => false,
                    'message' => 'Invalid date format. Use YYYY-MM-DD',
                ], 400);
            }
        }

        // Valider les modifications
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

        $this->entityManager->flush();

        return $this->json([
            'success' => true,
            'message' => 'Profile updated successfully',
            'data' => $this->serializeUser($user),
        ]);
    }

    #[Route('/change-password', name: 'api_user_change_password', methods: ['POST'])]
    public function changePassword(Request $request): JsonResponse
    {
        $user = $this->security->getUser();
        
        if (!$user) {
            return $this->json([
                'success' => false,
                'message' => 'User not authenticated',
            ], 401);
        }

        $data = json_decode($request->getContent(), true);
        
        if (!isset($data['currentPassword']) || !isset($data['newPassword'])) {
            return $this->json([
                'success' => false,
                'message' => 'Current password and new password are required',
            ], 400);
        }

        // Vérifier le mot de passe actuel
        if (!$this->passwordHasher->isPasswordValid($user, $data['currentPassword'])) {
            return $this->json([
                'success' => false,
                'message' => 'Current password is incorrect',
            ], 400);
        }

        // Mettre à jour le mot de passe
        $hashedPassword = $this->passwordHasher->hashPassword($user, $data['newPassword']);
        $user->setPassword($hashedPassword);
        
        $this->entityManager->flush();

        return $this->json([
            'success' => true,
            'message' => 'Password changed successfully',
        ]);
    }

    #[Route('/addresses', name: 'api_user_addresses_list', methods: ['GET'])]
    public function listAddresses(): JsonResponse
    {
        $user = $this->security->getUser();
        
        if (!$user) {
            return $this->json([
                'success' => false,
                'message' => 'User not authenticated',
            ], 401);
        }

        $addresses = $this->entityManager->getRepository(Address::class)->findBy(['user' => $user], ['isDefault' => 'DESC']);
        
        $data = [];
        foreach ($addresses as $address) {
            $data[] = $this->serializeAddress($address);
        }

        return $this->json([
            'success' => true,
            'data' => $data,
        ]);
    }

    #[Route('/addresses/{id}', name: 'api_user_addresses_show', methods: ['GET'])]
    public function showAddress(int $id): JsonResponse
    {
        $user = $this->security->getUser();
        
        if (!$user) {
            return $this->json([
                'success' => false,
                'message' => 'User not authenticated',
            ], 401);
        }

        $address = $this->entityManager->getRepository(Address::class)->findOneBy([
            'id' => $id,
            'user' => $user,
        ]);

        if (!$address) {
            return $this->json([
                'success' => false,
                'message' => 'Address not found',
            ], 404);
        }

        return $this->json([
            'success' => true,
            'data' => $this->serializeAddress($address),
        ]);
    }

    #[Route('/addresses', name: 'api_user_addresses_create', methods: ['POST'])]
    public function createAddress(Request $request): JsonResponse
    {
        $user = $this->security->getUser();
        
        if (!$user) {
            return $this->json([
                'success' => false,
                'message' => 'User not authenticated',
            ], 401);
        }

        $data = json_decode($request->getContent(), true);
        
        $address = new Address();
        $address->setUser($user);
        $address->setFirstName($data['firstName'] ?? '');
        $address->setLastName($data['lastName'] ?? '');
        $address->setCompany($data['company'] ?? null);
        $address->setAddressLine1($data['addressLine1'] ?? '');
        $address->setAddressLine2($data['addressLine2'] ?? null);
        $address->setCity($data['city'] ?? '');
        $address->setState($data['state'] ?? null);
        $address->setPostalCode($data['postalCode'] ?? '');
        $address->setCountry($data['country'] ?? '');
        $address->setPhone($data['phone'] ?? null);
        $address->setIsDefault($data['isDefault'] ?? false);
        $address->setType($data['type'] ?? 'shipping');
        $address->setCreatedAt(new \DateTime());

        // Si c'est l'adresse par défaut, mettre à jour les autres adresses
        if ($address->getIsDefault()) {
            $this->resetDefaultAddresses($user, $address->getType());
        }

        // Valider l'adresse
        $errors = $this->validator->validate($address);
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

        $this->entityManager->persist($address);
        $this->entityManager->flush();

        return $this->json([
            'success' => true,
            'message' => 'Address created successfully',
            'data' => $this->serializeAddress($address),
        ], 201);
    }

    #[Route('/addresses/{id}', name: 'api_user_addresses_update', methods: ['PUT'])]
    public function updateAddress(int $id, Request $request): JsonResponse
    {
        $user = $this->security->getUser();
        
        if (!$user) {
            return $this->json([
                'success' => false,
                'message' => 'User not authenticated',
            ], 401);
        }

        $address = $this->entityManager->getRepository(Address::class)->findOneBy([
            'id' => $id,
            'user' => $user,
        ]);

        if (!$address) {
            return $this->json([
                'success' => false,
                'message' => 'Address not found',
            ], 404);
        }

        $data = json_decode($request->getContent(), true);
        
        if (isset($data['firstName'])) $address->setFirstName($data['firstName']);
        if (isset($data['lastName'])) $address->setLastName($data['lastName']);
        if (array_key_exists('company', $data)) $address->setCompany($data['company']);
        if (isset($data['addressLine1'])) $address->setAddressLine1($data['addressLine1']);
        if (array_key_exists('addressLine2', $data)) $address->setAddressLine2($data['addressLine2']);
        if (isset($data['city'])) $address->setCity($data['city']);
        if (array_key_exists('state', $data)) $address->setState($data['state']);
        if (isset($data['postalCode'])) $address->setPostalCode($data['postalCode']);
        if (isset($data['country'])) $address->setCountry($data['country']);
        if (array_key_exists('phone', $data)) $address->setPhone($data['phone']);
        if (isset($data['isDefault'])) $address->setIsDefault($data['isDefault']);
        if (isset($data['type'])) $address->setType($data['type']);
        
        $address->setUpdatedAt(new \DateTime());

        // Si c'est l'adresse par défaut, mettre à jour les autres adresses
        if ($address->getIsDefault()) {
            $this->resetDefaultAddresses($user, $address->getType(), $address->getId());
        }

        // Valider l'adresse
        $errors = $this->validator->validate($address);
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

        $this->entityManager->flush();

        return $this->json([
            'success' => true,
            'message' => 'Address updated successfully',
            'data' => $this->serializeAddress($address),
        ]);
    }

    #[Route('/addresses/{id}', name: 'api_user_addresses_delete', methods: ['DELETE'])]
    public function deleteAddress(int $id): JsonResponse
    {
        $user = $this->security->getUser();
        
        if (!$user) {
            return $this->json([
                'success' => false,
                'message' => 'User not authenticated',
            ], 401);
        }

        $address = $this->entityManager->getRepository(Address::class)->findOneBy([
            'id' => $id,
            'user' => $user,
        ]);

        if (!$address) {
            return $this->json([
                'success' => false,
                'message' => 'Address not found',
            ], 404);
        }

        // Vérifier si l'adresse est utilisée dans des commandes
        $orderRepo = $this->entityManager->getRepository(Order::class);
        $usedInOrders = $orderRepo->createQueryBuilder('o')
            ->where('o.shippingAddress = :address OR o.billingAddress = :address')
            ->setParameter('address', $address)
            ->setMaxResults(1)
            ->getQuery()
            ->getResult();

        if (count($usedInOrders) > 0) {
            // Au lieu de supprimer, marquer comme inactif
            $address->setIsActive(false);
            $this->entityManager->flush();
            
            return $this->json([
                'success' => true,
                'message' => 'Address has been deactivated as it is used in existing orders',
            ]);
        }

        // Sinon, supprimer complètement
        $this->entityManager->remove($address);
        $this->entityManager->flush();

        return $this->json([
            'success' => true,
            'message' => 'Address deleted successfully',
        ]);
    }

    #[Route('/settings', name: 'api_user_settings', methods: ['GET'])]
    public function getSettings(): JsonResponse
    {
        $user = $this->security->getUser();
        
        if (!$user) {
            return $this->json([
                'success' => false,
                'message' => 'User not authenticated',
            ], 401);
        }

        $settings = $user->getSettings();
        if (!$settings) {
            $settings = new UserSettings();
            $settings->setUser($user);
            $this->entityManager->persist($settings);
            $this->entityManager->flush();
        }

        return $this->json([
            'success' => true,
            'data' => [
                'emailNotifications' => $settings->getEmailNotifications(),
                'smsNotifications' => $settings->getSmsNotifications(),
                'newsletter' => $settings->getNewsletter(),
                'preferredLanguage' => $settings->getPreferredLanguage(),
                'preferredCurrency' => $settings->getPreferredCurrency(),
                'twoFactorEnabled' => $settings->isTwoFactorEnabled(),
                'showTutorial' => $settings->isShowTutorial(),
            ],
        ]);
    }

    #[Route('/settings', name: 'api_user_update_settings', methods: ['PUT'])]
    public function updateSettings(Request $request): JsonResponse
    {
        $user = $this->security->getUser();
        
        if (!$user) {
            return $this->json([
                'success' => false,
                'message' => 'User not authenticated',
            ], 401);
        }

        $settings = $user->getSettings();
        if (!$settings) {
            $settings = new UserSettings();
            $settings->setUser($user);
        }

        $data = json_decode($request->getContent(), true);
        
        if (array_key_exists('emailNotifications', $data)) {
            $settings->setEmailNotifications($data['emailNotifications']);
        }
        
        if (array_key_exists('smsNotifications', $data)) {
            $settings->setSmsNotifications($data['smsNotifications']);
        }
        
        if (array_key_exists('newsletter', $data)) {
            $settings->setNewsletter($data['newsletter']);
        }
        
        if (isset($data['preferredLanguage'])) {
            $settings->setPreferredLanguage($data['preferredLanguage']);
        }
        
        if (isset($data['preferredCurrency'])) {
            $settings->setPreferredCurrency($data['preferredCurrency']);
        }
        
        if (array_key_exists('twoFactorEnabled', $data)) {
            $settings->setTwoFactorEnabled($data['twoFactorEnabled']);
        }
        
        if (array_key_exists('showTutorial', $data)) {
            $settings->setShowTutorial($data['showTutorial']);
        }

        $this->entityManager->persist($settings);
        $this->entityManager->flush();

        return $this->json([
            'success' => true,
            'message' => 'Settings updated successfully',
        ]);
    }

    private function serializeUser(User $user): array
    {
        return [
            'id' => $user->getId(),
            'email' => $user->getEmail(),
            'phone' => $user->getPhone(),
            'firstName' => $user->getFirstName(),
            'lastName' => $user->getLastName(),
            'fullName' => $user->getFullName(),
            'roles' => $user->getRoles(),
            'isVerified' => $user->isVerified(),
            'dateOfBirth' => $user->getDateOfBirth() ? $user->getDateOfBirth()->format('Y-m-d') : null,
            'createdAt' => $user->getCreatedAt() ? $user->getCreatedAt()->format('Y-m-d H:i:s') : null,
            'updatedAt' => $user->getUpdatedAt() ? $user->getUpdatedAt()->format('Y-m-d H:i:s') : null,
        ];
    }

    private function serializeAddress(Address $address): array
    {
        return [
            'id' => $address->getId(),
            'firstName' => $address->getFirstName(),
            'lastName' => $address->getLastName(),
            'company' => $address->getCompany(),
            'addressLine1' => $address->getAddressLine1(),
            'addressLine2' => $address->getAddressLine2(),
            'city' => $address->getCity(),
            'state' => $address->getState(),
            'postalCode' => $address->getPostalCode(),
            'country' => $address->getCountry(),
            'phone' => $address->getPhone(),
            'isDefault' => $address->getIsDefault(),
            'type' => $address->getType(),
            'isActive' => $address->isActive(),
            'createdAt' => $address->getCreatedAt() ? $address->getCreatedAt()->format('Y-m-d H:i:s') : null,
            'updatedAt' => $address->getUpdatedAt() ? $address->getUpdatedAt()->format('Y-m-d H:i:s') : null,
        ];
    }

    private function resetDefaultAddresses(User $user, string $type, ?int $excludeId = null): void
    {
        $qb = $this->entityManager->createQueryBuilder();
        $qb->update(Address::class, 'a')
            ->set('a.isDefault', ':false')
            ->where('a.user = :user')
            ->andWhere('a.type = :type')
            ->setParameter('false', false)
            ->setParameter('user', $user)
            ->setParameter('type', $type);

        if ($excludeId !== null) {
            $qb->andWhere('a.id != :excludeId')
                ->setParameter('excludeId', $excludeId);
        }

        $qb->getQuery()->execute();
    }
}
