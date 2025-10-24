<?php

namespace App\Entity;

use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\Get;
use ApiPlatform\Metadata\Post;
use ApiPlatform\Metadata\Put;
use ApiPlatform\Metadata\Patch;
use ApiPlatform\Metadata\Delete;
use ApiPlatform\Metadata\GetCollection;
use App\Repository\InventoryRepository;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Validator\Constraints as Assert;
use Symfony\Component\Serializer\Annotation\Groups;

#[ORM\Entity(repositoryClass: InventoryRepository::class)]
#[ApiResource(
    operations: [
        new Get(),
        new Put(security: 'is_granted("ROLE_ADMIN")'),
        new Patch(security: 'is_granted("ROLE_ADMIN")'),
        new Delete(security: 'is_granted("ROLE_ADMIN")'),
        new GetCollection(),
        new Post(security: 'is_granted("ROLE_ADMIN")'),
    ],
    normalizationContext: ['groups' => ['inventory:read']],
    denormalizationContext: ['groups' => ['inventory:write']],
    security: 'is_granted("ROLE_USER")'
)]
class Inventory
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    #[Groups(['inventory:read'])]
    private ?int $id = null;

    #[ORM\ManyToOne(targetEntity: Product::class, inversedBy: 'inventory')]
    #[ORM\JoinColumn(nullable: false)]
    #[Assert\NotNull]
    #[Groups(['inventory:read', 'inventory:write'])]
    private Product $product;

    #[ORM\ManyToOne(targetEntity: ProductVariant::class, inversedBy: 'inventory')]
    #[Groups(['inventory:read', 'inventory:write'])]
    private ?ProductVariant $variant = null;

    #[ORM\Column(type: 'integer')]
    #[Assert\NotBlank]
    #[Assert\PositiveOrZero]
    #[Groups(['inventory:read', 'inventory:write'])]
    private int $quantity = 0;

    #[ORM\Column(type: 'string', length: 100)]
    #[Assert\NotBlank]
    #[Assert\Length(max: 100)]
    #[Groups(['inventory:read', 'inventory:write'])]
    private string $location;

    #[ORM\Column(type: 'integer')]
    #[Assert\NotBlank]
    #[Assert\PositiveOrZero]
    #[Groups(['inventory:read', 'inventory:write'])]
    private int $lowStockThreshold = 5;

    #[ORM\Column]
    #[Groups(['inventory:read'])]
    private \DateTimeImmutable $updatedAt;

    public function __construct()
    {
        $this->updatedAt = new \DateTimeImmutable();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getProduct(): Product
    {
        return $this->product;
    }

    public function setProduct(Product $product): self
    {
        $this->product = $product;
        return $this;
    }

    public function getVariant(): ?ProductVariant
    {
        return $this->variant;
    }

    public function setVariant(?ProductVariant $variant): self
    {
        $this->variant = $variant;
        return $this;
    }

    public function getQuantity(): int
    {
        return $this->quantity;
    }

    public function setQuantity(int $quantity): self
    {
        $this->quantity = max(0, $quantity);
        $this->updatedAt = new \DateTimeImmutable();
        return $this;
    }

    public function increaseQuantity(int $amount = 1): self
    {
        $this->quantity += abs($amount);
        $this->updatedAt = new \DateTimeImmutable();
        return $this;
    }

    public function decreaseQuantity(int $amount = 1): self
    {
        $this->quantity = max(0, $this->quantity - abs($amount));
        $this->updatedAt = new \DateTimeImmutable();
        return $this;
    }

    public function getLocation(): string
    {
        return $this->location;
    }

    public function setLocation(string $location): self
    {
        $this->location = $location;
        return $this;
    }

    public function getLowStockThreshold(): int
    {
        return $this->lowStockThreshold;
    }

    public function setLowStockThreshold(int $lowStockThreshold): self
    {
        $this->lowStockThreshold = max(0, $lowStockThreshold);
        return $this;
    }

    #[Groups(['inventory:read'])]
    public function isLowStock(): bool
    {
        return $this->quantity <= $this->lowStockThreshold;
    }

    #[Groups(['inventory:read'])]
    public function isOutOfStock(): bool
    {
        return $this->quantity === 0;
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
        $name = $this->product->getName();
        if ($this->variant) {
            $name .= ' - ' . $this->variant->getName();
        }
        return sprintf('%s (%d en stock)', $name, $this->quantity);
    }
}