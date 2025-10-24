<?php

namespace App\Controller\Api;

use App\Entity\Address;
use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\Validator\Validator\ValidatorInterface;


#[Route('/api/addresses')]
class AddressController extends AbstractController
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

    #[Route('', name: 'api_addresses_list', methods: ['GET'])]
    public function index(): JsonResponse
    {
        $user = $this->security->getUser();
        $addresses = $this->entityManager->getRepository(Address::class)
            ->findBy(['user' => $user], ['isDefault' => 'DESC']);

        return $this->json([
            'success' => true,
            'data' => array_map([$this, 'serializeAddress'], $addresses),
        ]);
    }

    #[Route('/{id}', name: 'api_addresses_show', methods: ['GET'])]
    public function show(Address $address): JsonResponse
    {
        $this->denyAccessUnlessGranted('VIEW', $address);

        return $this->json([
            'success' => true,
            'data' => $this->serializeAddress($address),
        ]);
    }

    #[Route('', name: 'api_addresses_create', methods: ['POST'])]
    public function create(Request $request): JsonResponse
    {
        $user = $this->security->getUser();
        $data = json_decode($request->getContent(), true);

        $address = new Address();
        $address->setUser($user);
        $this->updateAddressFromData($address, $data);

        // Si c'est la première adresse ou si c'est marquée comme par défaut, la définir comme adresse par défaut
        $existingAddresses = $this->entityManager->getRepository(Address::class)
            ->findBy(['user' => $user]);

        if (empty($existingAddresses) || ($data['isDefault'] ?? false)) {
            $this->resetDefaultAddresses($user);
            $address->setIsDefault(true);
        }

        $errors = $this->validator->validate($address);
        if (count($errors) > 0) {
            return $this->json([
                'success' => false,
                'errors' => $this->formatValidationErrors($errors),
            ], 400);
        }

        $this->entityManager->persist($address);
        $this->entityManager->flush();

        return $this->json([
            'success' => true,
            'data' => $this->serializeAddress($address),
        ], 201);
    }

    #[Route('/{id}', name: 'api_addresses_update', methods: ['PUT'])]
    public function update(Address $address, Request $request): JsonResponse
    {
        $this->denyAccessUnlessGranted('EDIT', $address);

        $data = json_decode($request->getContent(), true);
        $this->updateAddressFromData($address, $data);

        // Si on veut définir cette adresse comme adresse par défaut
        if (isset($data['isDefault']) && $data['isDefault']) {
            $this->resetDefaultAddresses($address->getUser());
            $address->setIsDefault(true);
        }

        $errors = $this->validator->validate($address);
        if (count($errors) > 0) {
            return $this->json([
                'success' => false,
                'errors' => $this->formatValidationErrors($errors),
            ], 400);
        }

        $this->entityManager->flush();

        return $this->json([
            'success' => true,
            'data' => $this->serializeAddress($address),
        ]);
    }

    #[Route('/{id}/set-default', name: 'api_addresses_set_default', methods: ['POST'])]
    public function setDefault(Address $address): JsonResponse
    {
        $this->denyAccessUnlessGranted('EDIT', $address);

        $this->resetDefaultAddresses($address->getUser());
        $address->setIsDefault(true);
        $this->entityManager->flush();

        return $this->json([
            'success' => true,
            'message' => 'Adresse définie comme adresse par défaut',
        ]);
    }

    #[Route('/{id}', name: 'api_addresses_delete', methods: ['DELETE'])]
    public function delete(Address $address): JsonResponse
    {
        $this->denyAccessUnlessGranted('DELETE', $address);

        // Ne pas supprimer l'adresse si elle est utilisée dans des commandes
        $orders = $this->entityManager->getRepository('App\Entity\Order')
            ->createQueryBuilder('o')
            ->where('o.shippingAddress = :address OR o.billingAddress = :address')
            ->setParameter('address', $address)
            ->getQuery()
            ->getResult();

        if (count($orders) > 0) {
            return $this->json([
                'success' => false,
                'message' => 'Cette adresse est utilisée dans des commandes et ne peut pas être supprimée',
            ], 400);
        }

        $this->entityManager->remove($address);
        $this->entityManager->flush();

        return $this->json([
            'success' => true,
            'message' => 'Adresse supprimée avec succès',
        ]);
    }

    private function updateAddressFromData(Address $address, array $data): void
    {
        $mapping = [
            'firstName' => 'setFirstName',
            'lastName' => 'setLastName',
            'company' => 'setCompany',
            'addressLine1' => 'setAddressLine1',
            'addressLine2' => 'setAddressLine2',
            'city' => 'setCity',
            'postalCode' => 'setPostalCode',
            'country' => 'setCountry',
            'phone' => 'setPhone',
            'type' => 'setType',
            'isDefault' => 'setIsDefault',
        ];

        foreach ($mapping as $key => $method) {
            if (array_key_exists($key, $data)) {
                $address->$method($data[$key]);
            }
        }
    }

    private function resetDefaultAddresses(User $user): void
    {
        $defaultAddresses = $this->entityManager->getRepository(Address::class)
            ->findBy(['user' => $user, 'isDefault' => true]);

        foreach ($defaultAddresses as $defaultAddress) {
            $defaultAddress->setIsDefault(false);
        }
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
            'postalCode' => $address->getPostalCode(),
            'country' => $address->getCountry(),
            'phone' => $address->getPhone(),
            'type' => $address->getType(),
            'isDefault' => $address->getIsDefault(),
            'createdAt' => $address->getCreatedAt() ? $address->getCreatedAt()->format('c') : null,
            'updatedAt' => $address->getUpdatedAt() ? $address->getUpdatedAt()->format('c') : null,
        ];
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
