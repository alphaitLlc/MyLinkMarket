<?php

namespace App\Entity;

use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\Get;
use ApiPlatform\Metadata\GetCollection;
use ApiPlatform\Metadata\Post;
use ApiPlatform\Metadata\Put;
use ApiPlatform\Metadata\Patch;
use ApiPlatform\Metadata\Delete;
use ApiPlatform\Doctrine\Orm\Filter\SearchFilter;
use ApiPlatform\Metadata\ApiFilter;
use App\Repository\OrderItemRepository;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Serializer\Annotation\Groups;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity(repositoryClass: OrderItemRepository::class)]
#[ApiResource(
    operations: [
        new GetCollection(
            normalizationContext: ['groups' => ['order_item:read:collection']],
            security: "is_granted('ROLE_ADMIN')"
        ),
        new Get(
            normalizationContext: ['groups' => ['order_item:read']],
            security: "is_granted('ROLE_ADMIN') or (is_granted('ROLE_USER') and object.getOrder().getUser() == user)"
        ),
        new Post(
            denormalizationContext: ['groups' => ['order_item:write']],
            normalizationContext: ['groups' => ['order_item:read']],
            security: "is_granted('ROLE_USER')"
        ),
        new Put(
            denormalizationContext: ['groups' => ['order_item:update']],
            normalizationContext: ['groups' => ['order_item:read']],
            security: "is_granted('ROLE_ADMIN') or (is_granted('ROLE_USER') and object.getOrder().getUser() == user and object.getOrder().getStatus() in ['cart', 'pending'])"
        ),
        new Patch(
            denormalizationContext: ['groups' => ['order_item:update']],
            normalizationContext: ['groups' => ['order_item:read']],
            security: "is_granted('ROLE_ADMIN') or (is_granted('ROLE_USER') and object.getOrder().getUser() == user and object.getOrder().getStatus() in ['cart', 'pending'])"
        ),
        new Delete(
            security: "is_granted('ROLE_ADMIN') or (is_granted('ROLE_USER') and object.getOrder().getUser() == user and object.getOrder().getStatus() in ['cart', 'pending'])"
        )
    ],
    normalizationContext: ['groups' => ['order_item:read']],
    denormalizationContext: ['groups' => ['order_item:write']]
)]
#[ApiFilter(SearchFilter::class, properties: [
    'order.id' => 'exact',
    'product.id' => 'exact',
    'order.status' => 'exact',
    'order.orderNumber' => 'partial'
])]
class OrderItem
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    #[Groups(['order_item:read', 'order_item:read:collection', 'order:read'])]
    private ?int $id = null;

    #[ORM\ManyToOne(targetEntity: Order::class, inversedBy: 'items')]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    #[Assert\NotNull]
    #[Groups(['order_item:write'])]
    private Order $order;

    #[ORM\ManyToOne(targetEntity: Product::class)]
    #[ORM\JoinColumn(nullable: false)]
    #[Assert\NotNull]
    #[Groups(['order_item:read', 'order_item:read:collection', 'order_item:write', 'order:read'])]
    private Product $product;

    #[ORM\ManyToOne(targetEntity: ProductVariant::class)]
    #[Groups(['order_item:read', 'order_item:read:collection', 'order_item:write', 'order:read'])]
    private ?ProductVariant $variant = null;

    #[ORM\Column(type: 'integer')]
    #[Assert\Positive]
    #[Groups(['order_item:read', 'order_item:read:collection', 'order_item:write', 'order_item:update', 'order:read'])]
    private int $quantity = 1;

    #[ORM\Column(type: 'decimal', precision: 10, scale: 2)]
    #[Assert\PositiveOrZero]
    #[Groups(['order_item:read', 'order_item:read:collection', 'order:read'])]
    private string $price;

    #[ORM\Column(type: 'decimal', precision: 10, scale: 2, nullable: true)]
    #[Assert\PositiveOrZero]
    #[Groups(['order_item:read', 'order_item:read:collection', 'order:read'])]
    private ?string $originalPrice = null;

    #[ORM\Column(type: 'decimal', precision: 10, scale: 2)]
    #[Assert\PositiveOrZero]
    #[Groups(['order_item:read', 'order_item:read:collection', 'order:read'])]
    private string $total;

    #[ORM\Column(type: 'json', nullable: true)]
    #[Groups(['order_item:read', 'order_item:read:collection', 'order_item:write', 'order:read'])]
    private ?array $variantData = null;

    #[ORM\Column(type: 'decimal', precision: 10, scale: 2, nullable: true)]
    #[Groups(['order_item:read', 'order_item:read:collection', 'order:read'])]
    private ?string $weight = null;

    #[ORM\Column(length: 50, nullable: true)]
    #[Groups(['order_item:read', 'order_item:read:collection', 'order:read'])]
    private ?string $sku = null;

    #[ORM\Column(type: 'datetime_immutable')]
    #[Groups(['order_item:read', 'order_item:read:collection'])]
    private \DateTimeImmutable $createdAt;

    #[ORM\Column(type: 'datetime_immutable', nullable: true)]
    #[Groups(['order_item:read'])]
    private ?\DateTimeImmutable $updatedAt = null;

    public function __construct()
    {
        $this->price = '0.00';
        $this->total = '0.00';
        $this->createdAt = new \DateTimeImmutable();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getOrder(): Order
    {
        return $this->order;
    }

    public function setOrder(Order $order): self
    {
        $this->order = $order;
        return $this;
    }

    public function getProduct(): Product
    {
        return $this->product;
    }

    public function setProduct(Product $product): self
    {
        $this->product = $product;
        $this->price = $product->getPrice();
        $this->originalPrice = $product->getOriginalPrice();
        $this->sku = $product->getSku();
        $this->weight = $product->getWeight();
        $this->calculateTotal();
        return $this;
    }

    public function getVariant(): ?ProductVariant
    {
        return $this->variant;
    }

    public function setVariant(?ProductVariant $variant): self
    {
        $this->variant = $variant;
        if ($variant) {
            $this->price = $variant->getPrice() ?? $this->product->getPrice();
            $this->originalPrice = $variant->getOriginalPrice() ?? $this->product->getOriginalPrice();
            $this->sku = $variant->getSku() ?? $this->product->getSku();
            $this->weight = $variant->getWeight() ?? $this->product->getWeight();
            
            // Stocker les données de la variante
            $this->variantData = [
                'variant_id' => $variant->getId(),
                'options' => $variant->getOptions(),
                'attributes' => $variant->getAttributes()
            ];
        }
        $this->calculateTotal();
        return $this;
    }

    public function getQuantity(): int
    {
        return $this->quantity;
    }

    public function setQuantity(int $quantity): self
    {
        $this->quantity = max(1, $quantity);
        $this->calculateTotal();
        $this->updatedAt = new \DateTimeImmutable();
        return $this;
    }

    public function getPrice(): string
    {
        return $this->price;
    }

    public function setPrice(string $price): self
    {
        $this->price = $price;
        $this->calculateTotal();
        $this->updatedAt = new \DateTimeImmutable();
        return $this;
    }

    public function getOriginalPrice(): ?string
    {
        return $this->originalPrice;
    }

    public function setOriginalPrice(?string $originalPrice): self
    {
        $this->originalPrice = $originalPrice;
        $this->updatedAt = new \DateTimeImmutable();
        return $this;
    }

    public function getTotal(): string
    {
        return $this->total;
    }

    public function calculateTotal(): self
    {
        $this->total = bcmul($this->price, (string) $this->quantity, 2);
        $this->updatedAt = new \DateTimeImmutable();
        return $this;
    }

    public function getVariantData(): ?array
    {
        return $this->variantData;
    }

    public function setVariantData(?array $variantData): self
    {
        $this->variantData = $variantData;
        $this->updatedAt = new \DateTimeImmutable();
        return $this;
    }

    public function getWeight(): ?string
    {
        return $this->weight;
    }

    public function setWeight(?string $weight): self
    {
        $this->weight = $weight;
        return $this;
    }

    public function getSku(): ?string
    {
        return $this->sku;
    }

    public function setSku(?string $sku): self
    {
        $this->sku = $sku;
        return $this;
    }

    public function getCreatedAt(): \DateTimeImmutable
    {
        return $this->createdAt;
    }

    public function getUpdatedAt(): ?\DateTimeImmutable
    {
        return $this->updatedAt;
    }

    #[Groups(['order_item:read', 'order_item:read:collection', 'order:read'])]
    public function getVariantName(): ?string
    {
        if (empty($this->variantData) || !isset($this->variantData['options'])) {
            return null;
        }
        
        $parts = [];
        foreach ($this->variantData['options'] as $key => $value) {
            $parts[] = ucfirst($key) . ': ' . $value;
        }
        
        return implode(', ', $parts);
    }

    #[Groups(['order_item:read', 'order_item:read:collection', 'order:read'])]
    public function getItemName(): string
    {
        $name = $this->product->getName();
        $variantName = $this->getVariantName();
        
        if ($variantName) {
            $name .= ' (' . $variantName . ')';
        }
        
        return $name;
    }

    #[Groups(['order_item:read', 'order_item:read:collection', 'order:read'])]
    public function getImageUrl(): ?string
    {
        if ($this->variant && $this->variant->getImage()) {
            return $this->variant->getImage();
        }
        
        return $this->product->getMainImage();
    }

    public function increaseQuantity(int $quantity = 1): self
    {
        $this->quantity += $quantity;
        $this->calculateTotal();
        $this->updatedAt = new \DateTimeImmutable();
        return $this;
    }

    public function decreaseQuantity(int $quantity = 1): self
    {
        $this->quantity = max(1, $this->quantity - $quantity);
        $this->calculateTotal();
        $this->updatedAt = new \DateTimeImmutable();
        return $this;
    }

    #[Groups(['order_item:read', 'order_item:read:collection', 'order:read'])]
    public function getDiscountAmount(): string
    {
        if ($this->originalPrice === null) {
            return '0.00';
        }
        
        $discountPerItem = bcsub($this->originalPrice, $this->price, 2);
        return bcmul($discountPerItem, (string) $this->quantity, 2);
    }

    #[Groups(['order_item:read', 'order_item:read:collection', 'order:read'])]
    public function getDiscountPercentage(): ?int
    {
        if ($this->originalPrice === null || (float) $this->originalPrice <= 0) {
            return null;
        }
        
        $discount = (1 - (float) $this->price / (float) $this->originalPrice) * 100;
        return (int) round($discount);
    }

    #[Groups(['order_item:read', 'order_item:read:collection', 'order:read'])]
    public function getTotalWeight(): ?string
    {
        if ($this->weight === null) {
            return null;
        }
        
        return bcmul($this->weight, (string) $this->quantity, 2);
    }

    #[Groups(['order_item:read', 'order_item:read:collection', 'order:read'])]
    public function hasDiscount(): bool
    {
        return $this->originalPrice !== null && $this->originalPrice !== $this->price;
    }

    #[Groups(['order_item:read', 'order_item:read:collection', 'order:read'])]
    public function isAvailable(): bool
    {
        if ($this->variant) {
            return $this->variant->getStock() >= $this->quantity;
        }
        
        return $this->product->getStock() >= $this->quantity;
    }

    public function __toString(): string
    {
        return $this->getItemName() . ' x ' . $this->quantity;
    }
}