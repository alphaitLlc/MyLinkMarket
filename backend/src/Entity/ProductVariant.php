<?php

namespace App\Entity;

use App\Repository\ProductVariantRepository;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Validator\Constraints as Assert;
use Symfony\Component\Serializer\Annotation\Groups;
use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\Get;
use ApiPlatform\Metadata\GetCollection;
use ApiPlatform\Metadata\Post;
use ApiPlatform\Metadata\Put;
use ApiPlatform\Metadata\Delete;
use ApiPlatform\Metadata\Patch;

#[ApiResource(
    operations: [
        new Get(normalizationContext: ['groups' => ['product_variant:read', 'product_variant:item:read']]),
        new GetCollection(normalizationContext: ['groups' => ['product_variant:read']]),
        new Post(denormalizationContext: ['groups' => ['product_variant:write']]),
        new Put(denormalizationContext: ['groups' => ['product_variant:write']]),
        new Patch(denormalizationContext: ['groups' => ['product_variant:write']]),
        new Delete(),
    ],
    order: ['createdAt' => 'DESC']
)]
#[ORM\Entity(repositoryClass: ProductVariantRepository::class)]
#[ORM\HasLifecycleCallbacks]
class ProductVariant
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    #[Groups(['product_variant:read', 'product:read'])]
    private ?int $id = null;

    #[ORM\ManyToOne(targetEntity: Product::class, inversedBy: 'variants')]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    #[Groups(['product_variant:read'])]
    private Product $product;

    #[ORM\Column(length: 100, unique: true)]
    #[Assert\NotBlank]
    #[Assert\Length(max: 100)]
    #[Groups(['product_variant:read', 'product_variant:write', 'product:read'])]
    private string $sku;

    #[ORM\Column(type: 'string', length: 100, nullable: true)]
    #[Assert\Length(max: 100)]
    #[Assert\Regex(pattern: '/^[0-9]+$/')]
    #[Groups(['product_variant:read', 'product_variant:write'])]
    private ?string $barcode = null;

    #[ORM\Column(type: 'decimal', precision: 10, scale: 2)]
    #[Assert\NotBlank]
    #[Assert\PositiveOrZero]
    #[Groups(['product_variant:read', 'product_variant:write', 'product:read'])]
    private string $price;

    #[ORM\Column(type: 'decimal', precision: 10, scale: 2, nullable: true)]
    #[Assert\PositiveOrZero]
    #[Groups(['product_variant:read', 'product_variant:write'])]
    private ?string $originalPrice = null;

    #[ORM\Column(type: 'integer')]
    #[Assert\NotBlank]
    #[Assert\PositiveOrZero]
    #[Groups(['product_variant:read', 'product_variant:write'])]
    private int $stock = 0;

    #[ORM\Column(type: 'integer', options: ['default' => 5])]
    #[Groups(['product_variant:read', 'product_variant:write'])]
    private int $lowStockThreshold = 5;

    #[ORM\Column(type: 'boolean', options: ['default' => true])]
    #[Groups(['product_variant:read', 'product_variant:write'])]
    private bool $isActive = true;

    #[ORM\Column(type: 'json')]
    #[Groups(['product_variant:read', 'product_variant:write'])]
    private array $attributes = [];

    #[ORM\Column(type: 'string', length: 50, nullable: true)]
    #[Groups(['product_variant:read', 'product_variant:write', 'product:read'])]
    private ?string $size = null;

    #[ORM\Column(type: 'string', length: 50, nullable: true)]
    #[Groups(['product_variant:read', 'product_variant:write', 'product:read'])]
    private ?string $color = null;

    #[ORM\Column(type: 'string', length: 50, nullable: true)]
    #[Groups(['product_variant:read', 'product_variant:write'])]
    private ?string $material = null;

    #[ORM\Column(type: 'float', nullable: true)]
    #[Groups(['product_variant:read', 'product_variant:write'])]
    private ?float $weight = null;

    #[ORM\Column(type: 'float', nullable: true)]
    #[Groups(['product_variant:read', 'product_variant:write'])]
    private ?float $length = null;

    #[ORM\Column(type: 'float', nullable: true)]
    #[Groups(['product_variant:read', 'product_variant:write'])]
    private ?float $width = null;

    #[ORM\Column(type: 'float', nullable: true)]
    #[Groups(['product_variant:read', 'product_variant:write'])]
    private ?float $height = null;

    #[ORM\Column(type: 'datetime_immutable')]
    #[Groups(['product_variant:read'])]
    private \DateTimeImmutable $createdAt;

    #[ORM\Column(type: 'datetime_immutable')]
    #[Groups(['product_variant:read'])]
    private \DateTimeImmutable $updatedAt;

    public function __construct()
    {
        $this->createdAt = new \DateTimeImmutable();
        $this->updatedAt = new \DateTimeImmutable();
    }

    #[ORM\PreUpdate]
    public function setUpdatedAtValue(): void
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

    public function getSku(): string
    {
        return $this->sku;
    }

    public function setSku(string $sku): self
    {
        $this->sku = $sku;
        return $this;
    }

    public function getBarcode(): ?string
    {
        return $this->barcode;
    }

    public function setBarcode(?string $barcode): self
    {
        $this->barcode = $barcode;
        return $this;
    }

    public function getPrice(): string
    {
        return $this->price;
    }

    public function setPrice(string $price): self
    {
        $this->price = $price;
        return $this;
    }

    public function getOriginalPrice(): ?string
    {
        return $this->originalPrice;
    }

    public function setOriginalPrice(?string $originalPrice): self
    {
        $this->originalPrice = $originalPrice;
        return $this;
    }

    public function getStock(): int
    {
        return $this->stock;
    }

    public function setStock(int $stock): self
    {
        $this->stock = max(0, $stock);
        return $this;
    }

    public function increaseStock(int $quantity = 1): self
    {
        $this->stock += abs($quantity);
        return $this;
    }

    public function decreaseStock(int $quantity = 1): self
    {
        $this->stock = max(0, $this->stock - abs($quantity));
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

    #[Groups(['product_variant:read'])]
    public function isLowOnStock(): bool
    {
        return $this->stock <= $this->lowStockThreshold;
    }

    #[Groups(['product_variant:read'])]
    public function isInStock(): bool
    {
        return $this->stock > 0;
    }

    public function isActive(): bool
    {
        return $this->isActive;
    }

    public function setIsActive(bool $isActive): self
    {
        $this->isActive = $isActive;
        return $this;
    }

    public function getAttributes(): array
    {
        return $this->attributes;
    }

    public function setAttributes(array $attributes): self
    {
        $this->attributes = $attributes;
        return $this;
    }

    public function getAttribute(string $key, $default = null)
    {
        return $this->attributes[$key] ?? $default;
    }

    public function setAttribute(string $key, $value): self
    {
        $this->attributes[$key] = $value;
        return $this;
    }

    public function removeAttribute(string $key): self
    {
        if (isset($this->attributes[$key])) {
            unset($this->attributes[$key]);
        }
        return $this;
    }

    public function getSize(): ?string
    {
        return $this->size;
    }

    public function setSize(?string $size): self
    {
        $this->size = $size;
        return $this;
    }

    public function getColor(): ?string
    {
        return $this->color;
    }

    public function setColor(?string $color): self
    {
        $this->color = $color;
        return $this;
    }

    public function getMaterial(): ?string
    {
        return $this->material;
    }

    public function setMaterial(?string $material): self
    {
        $this->material = $material;
        return $this;
    }

    public function getWeight(): ?float
    {
        return $this->weight;
    }

    public function setWeight(?float $weight): self
    {
        $this->weight = $weight;
        return $this;
    }

    public function getLength(): ?float
    {
        return $this->length;
    }

    public function setLength(?float $length): self
    {
        $this->length = $length;
        return $this;
    }

    public function getWidth(): ?float
    {
        return $this->width;
    }

    public function setWidth(?float $width): self
    {
        $this->width = $width;
        return $this;
    }

    public function getHeight(): ?float
    {
        return $this->height;
    }

    public function setHeight(?float $height): self
    {
        $this->height = $height;
        return $this;
    }

    #[Groups(['product_variant:read'])]
    public function getDimensions(): ?array
    {
        if ($this->length === null || $this->width === null || $this->height === null) {
            return null;
        }
        
        return [
            'length' => $this->length,
            'width' => $this->width,
            'height' => $this->height,
        ];
    }

    public function setDimensions(?float $length, ?float $width, ?float $height): self
    {
        $this->length = $length;
        $this->width = $width;
        $this->height = $height;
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

    #[Groups(['product_variant:read', 'product:read'])]
    public function getDisplayName(): string
    {
        $parts = [];
        
        if ($this->color) {
            $parts[] = ucfirst($this->color);
        }
        
        if ($this->size) {
            $parts[] = strtoupper($this->size);
        }
        
        if ($this->material) {
            $parts[] = ucfirst($this->material);
        }
        
        if (empty($parts)) {
            return 'Default';
        }
        
        return implode(' - ', $parts);
    }

    #[Groups(['product_variant:read'])]
    public function getFullName(): string
    {
        return sprintf('%s - %s', $this->product->getName(), $this->getDisplayName());
    }

    #[Groups(['product_variant:read'])]
    public function getPriceDifference(): float
    {
        if ($this->originalPrice === null) {
            return 0;
        }
        
        return (float) $this->originalPrice - (float) $this->price;
    }

    #[Groups(['product_variant:read'])]
    public function getDiscountPercentage(): ?int
    {
        if ($this->originalPrice === null || (float) $this->originalPrice <= 0) {
            return null;
        }
        
        $discount = (1 - (float) $this->price / (float) $this->originalPrice) * 100;
        return (int) round($discount);
    }

    #[Groups(['product_variant:read'])]
    public function getImage(): ?string
    {
        return $this->getAttribute('image') ?? $this->product->getImage();
    }

    #[Groups(['product_variant:read'])]
    public function getImages(): array
    {
        return $this->getAttribute('images', $this->product->getImages());
    }

    #[Groups(['product_variant:read'])]
    public function isOnSale(): bool
    {
        return $this->originalPrice !== null && (float)$this->originalPrice > (float)$this->price;
    }

    public function __toString(): string
    {
        return $this->getDisplayName();
    }
}