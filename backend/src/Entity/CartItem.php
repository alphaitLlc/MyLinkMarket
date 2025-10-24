<?php

namespace App\Entity;

use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\Get;
use ApiPlatform\Metadata\Post;
use ApiPlatform\Metadata\Put;
use ApiPlatform\Metadata\Delete;
use App\Repository\CartItemRepository;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Serializer\Annotation\Groups;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity(repositoryClass: CartItemRepository::class)]
#[ApiResource(
    operations: [
        new Get(
            normalizationContext: ['groups' => ['cart_item:read']],
            security: "is_granted('ROLE_USER') and object.getCart().getUser() == user"
        ),
        new Post(
            denormalizationContext: ['groups' => ['cart_item:write']],
            security: "is_granted('ROLE_USER')"
        ),
        new Put(
            denormalizationContext: ['groups' => ['cart_item:write']],
            security: "is_granted('ROLE_USER') and object.getCart().getUser() == user"
        ),
        new Delete(
            security: "is_granted('ROLE_USER') and object.getCart().getUser() == user"
        )
    ]
)]
class CartItem
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    #[Groups(['cart_item:read', 'cart:read'])]
    private ?int $id = null;

    #[ORM\ManyToOne(targetEntity: Cart::class, inversedBy: 'items')]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    private Cart $cart;

    #[ORM\ManyToOne(targetEntity: Product::class)]
    #[ORM\JoinColumn(nullable: false)]
    #[Groups(['cart_item:read', 'cart_item:write', 'cart:read'])]
    private Product $product;

    #[ORM\Column(type: 'integer')]
    #[Assert\Positive]
    #[Groups(['cart_item:read', 'cart_item:write', 'cart:read'])]
    private int $quantity = 1;

    #[ORM\Column(type: 'decimal', precision: 12, scale: 2)]
    #[Assert\Positive]
    #[Groups(['cart_item:read', 'cart:read'])]
    private string $price;

    #[ORM\Column(type: 'decimal', precision: 12, scale: 2, nullable: true)]
    #[Groups(['cart_item:read', 'cart:read'])]
    private ?string $originalPrice = null;

    #[ORM\Column(type: 'json', nullable: true)]
    #[Groups(['cart_item:read', 'cart_item:write', 'cart:read'])]
    private ?array $variantData = null;

    #[ORM\Column(type: 'datetime_immutable')]
    #[Groups(['cart_item:read'])]
    private \DateTimeImmutable $createdAt;

    #[ORM\Column(type: 'datetime_immutable')]
    #[Groups(['cart_item:read'])]
    private \DateTimeImmutable $updatedAt;

    public function __construct()
    {
      
        $this->createdAt = new \DateTimeImmutable();
        $this->updatedAt = new \DateTimeImmutable();
        $this->price = '0.00';
    }

    public function getId(): ?string
    {
        return $this->id;
    }

    public function getCart(): Cart
    {
        return $this->cart;
    }

    public function setCart(Cart $cart): self
    {
        $this->cart = $cart;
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
        return $this;
    }

    public function getQuantity(): int
    {
        return $this->quantity;
    }

    public function setQuantity(int $quantity): self
    {
        $this->quantity = max(1, $quantity);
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

    public function getCreatedAt(): \DateTimeImmutable
    {
        return $this->createdAt;
    }

    public function getUpdatedAt(): \DateTimeImmutable
    {
        return $this->updatedAt;
    }

    public function getTotal(): string
    {
        return bcmul($this->price, (string) $this->quantity, 2);
    }

    public function getVariantName(): ?string
    {
        if (empty($this->variantData)) {
            return null;
        }
        
        $parts = [];
        foreach ($this->variantData as $key => $value) {
            $parts[] = ucfirst($key) . ': ' . $value;
        }
        
        return implode(', ', $parts);
    }

    public function getItemName(): string
    {
        $name = $this->product->getName();
        $variantName = $this->getVariantName();
        
        if ($variantName) {
            $name .= ' (' . $variantName . ')';
        }
        
        return $name;
    }

    public function increaseQuantity(int $quantity = 1): self
    {
        $this->quantity += $quantity;
        $this->updatedAt = new \DateTimeImmutable();
        return $this;
    }

    public function decreaseQuantity(int $quantity = 1): self
    {
        $this->quantity = max(1, $this->quantity - $quantity);
        $this->updatedAt = new \DateTimeImmutable();
        return $this;
    }

    public function getDiscountAmount(): string
    {
        if ($this->originalPrice === null) {
            return '0.00';
        }
        
        return bcsub($this->originalPrice, $this->price, 2);
    }

    public function getDiscountPercentage(): ?int
    {
        if ($this->originalPrice === null || (float) $this->originalPrice <= 0) {
            return null;
        }
        
        $discount = (1 - (float) $this->price / (float) $this->originalPrice) * 100;
        return (int) round($discount);
    }

    public function toOrderItem(): OrderItem
    {
        $orderItem = new OrderItem();
        $orderItem->setProduct($this->getProduct());
        $orderItem->setQuantity($this->getQuantity());
        $orderItem->setPrice($this->getPrice());
        $orderItem->setOriginalPrice($this->getOriginalPrice());
        $orderItem->setVariantData($this->getVariantData());
        $orderItem->calculateTotal();
        
        return $orderItem;
    }

    public function __toString(): string
    {
        return $this->getItemName() . ' x ' . $this->quantity;
    }
}
