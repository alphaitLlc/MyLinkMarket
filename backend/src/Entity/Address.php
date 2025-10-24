<?php

namespace App\Entity;

use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\Get;
use ApiPlatform\Metadata\GetCollection;
use ApiPlatform\Metadata\Post;
use ApiPlatform\Metadata\Put;
use ApiPlatform\Metadata\Delete;
use App\Repository\AddressRepository;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Validator\Constraints as Assert;
use Symfony\Component\Serializer\Annotation\Groups;

#[ORM\Entity(repositoryClass: AddressRepository::class)]
#[ApiResource(
    operations: [
        new Get(),
        new GetCollection(),
        new Post(security: "is_granted('ROLE_USER')"),
        new Put(security: "is_granted('ROLE_USER') and object.getUser() == user"),
        new Delete(security: "is_granted('ROLE_USER') and object.getUser() == user")
    ],
    normalizationContext: ['groups' => ['address:read']],
    denormalizationContext: ['groups' => ['address:write']]
)]
class Address
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    #[Groups(['address:read'])]
    private ?int $id = null;

    #[ORM\ManyToOne(targetEntity: User::class, inversedBy: 'addresses')]
    #[ORM\JoinColumn(nullable: false)]
    #[Groups(['address:read'])]
    private User $user;

    #[ORM\Column(length: 255)]
    #[Assert\NotBlank]
    #[Groups(['address:read', 'address:write'])]
    private string $fullName;

    #[ORM\Column(length: 255)]
    #[Assert\NotBlank]
    #[Groups(['address:read', 'address:write'])]
    private string $street;

    #[ORM\Column(length: 100)]
    #[Assert\NotBlank]
    #[Groups(['address:read', 'address:write'])]
    private string $city;

    #[ORM\Column(length: 20)]
    #[Assert\NotBlank]
    #[Groups(['address:read', 'address:write'])]
    private string $postalCode;

    #[ORM\Column(length: 100)]
    #[Assert\NotBlank]
    #[Groups(['address:read', 'address:write'])]
    private string $country;

    #[ORM\Column(length: 20)]
    #[Assert\NotBlank]
    #[Groups(['address:read', 'address:write'])]
    private string $phone;

    #[ORM\Column(length: 20)]
    #[Assert\Choice(choices: ['shipping', 'billing'], message: 'Type must be either shipping or billing')]
    #[Groups(['address:read', 'address:write'])]
    private string $type = 'shipping';

    #[ORM\Column]
    #[Groups(['address:read', 'address:write'])]
    private bool $isDefault = false;

    #[ORM\Column(type: 'datetime_immutable')]
    #[Groups(['address:read'])]
    private \DateTimeImmutable $createdAt;

    #[ORM\Column(type: 'datetime_immutable')]
    #[Groups(['address:read'])]
    private \DateTimeImmutable $updatedAt;
    public function __construct()
    {
  
        $this->createdAt = new \DateTimeImmutable();
        $this->updatedAt = new \DateTimeImmutable();
    }

    public function getId(): ?string
    {
        return $this->id;
    }

    public function getUser(): User
    {
        return $this->user;
    }

    public function setUser(User $user): self
    {
        $this->user = $user;
        return $this;
    }

    public function getFullName(): string
    {
        return $this->fullName;
    }

    public function setFullName(string $fullName): self
    {
        $this->fullName = $fullName;
        return $this;
    }

    public function getStreet(): string
    {
        return $this->street;
    }

    public function setStreet(string $street): self
    {
        $this->street = $street;
        return $this;
    }

    public function getCity(): string
    {
        return $this->city;
    }

    public function setCity(string $city): self
    {
        $this->city = $city;
        return $this;
    }

    public function getPostalCode(): string
    {
        return $this->postalCode;
    }

    public function setPostalCode(string $postalCode): self
    {
        $this->postalCode = $postalCode;
        return $this;
    }

    public function getCountry(): string
    {
        return $this->country;
    }

    public function setCountry(string $country): self
    {
        $this->country = $country;
        return $this;
    }

    public function getPhone(): string
    {
        return $this->phone;
    }

    public function setPhone(string $phone): self
    {
        $this->phone = $phone;
        return $this;
    }

    public function getType(): string
    {
        return $this->type;
    }

    public function setType(string $type): self
    {
        $this->type = $type;
        return $this;
    }

    public function isDefault(): bool
    {
        return $this->isDefault;
    }

    // Compatibility alias for controller usage
    public function getIsDefault(): bool
    {
        return $this->isDefault;
    }

    public function setIsDefault(bool $isDefault): self
    {
        $this->isDefault = $isDefault;
        return $this;
    }

    public function getCreatedAt(): \DateTimeImmutable
    {
        return $this->createdAt;
    }

    public function getUpdatedAt(): \DateTimeImmutable
    {
        return $this->updatedAt;
    }

    public function setUpdatedAt(\DateTimeImmutable $updatedAt): self
    {
        $this->updatedAt = $updatedAt;
        return $this;
    }

    public function __toString(): string
    {
        return sprintf(
            '%s, %s, %s %s, %s',
            $this->street,
            $this->city,
            $this->postalCode,
            $this->country,
            $this->phone
        );
    }
}
