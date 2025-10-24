<?php
namespace App\Entity;

use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\Get;
use ApiPlatform\Metadata\Post;
use ApiPlatform\Metadata\Put;
use ApiPlatform\Metadata\Delete;
use ApiPlatform\Metadata\GetCollection;
use App\Repository\CartRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Serializer\Annotation\Groups;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity(repositoryClass: CartRepository::class)]
#[ApiResource(
    operations: [
        new Get(
            normalizationContext: ['groups' => ['cart:read']],
            security: "is_granted('ROLE_USER') and object.getUser() == user"
        ),
        new GetCollection(
            normalizationContext: ['groups' => ['cart:list']],
            security: "is_granted('ROLE_ADMIN')"
        ),
        new Post(
            denormalizationContext: ['groups' => ['cart:write']],
            security: "is_granted('ROLE_USER')"
        ),
        new Put(
            denormalizationContext: ['groups' => ['cart:write']],
            security: "is_granted('ROLE_USER') and object.getUser() == user"
        ),
        new Delete(
            security: "is_granted('ROLE_USER') and object.getUser() == user"
        )
    ]
)]
class Cart
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    #[Groups(['cart:read', 'cart:list'])]
    private ?int $id = null;

    #[ORM\OneToOne(targetEntity: User::class, inversedBy: 'cart')]
    #[ORM\JoinColumn(nullable: false)]
    #[Groups(['cart:read'])]
    private User $user;

    #[ORM\OneToMany(
        mappedBy: 'cart', 
        targetEntity: CartItem::class, 
        cascade: ['persist', 'remove'], 
        orphanRemoval: true
    )]
    #[Groups(['cart:read', 'cart:write'])]
    private Collection $items;

    #[ORM\Column(type: 'datetime_immutable')]
    #[Groups(['cart:read'])]
    private \DateTimeImmutable $createdAt;

    #[ORM\Column(type: 'datetime_immutable')]
    #[Groups(['cart:read'])]
    private \DateTimeImmutable $updatedAt;

    #[ORM\Column(length: 20, nullable: true)]
    #[Groups(['cart:read', 'cart:write'])]
    private ?string $sessionId = null;

    #[ORM\Column(type: 'string', length: 50)]
    #[Groups(['cart:read'])]
    private string $status = 'active';

    public function __construct()
    {
      
        $this->items = new ArrayCollection();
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

    /**
     * @return Collection|CartItem[]
     */
    public function getItems(): Collection
    {
        return $this->items;
    }

    public function addItem(CartItem $item): self
    {
        if (!$this->items->contains($item)) {
            $this->items[] = $item;
            $item->setCart($this);
        }

        return $this;
    }

    public function removeItem(CartItem $item): self
    {
        if ($this->items->removeElement($item)) {
            if ($item->getCart() === $this) {
                $item->setCart(null);
            }
        }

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

    public function getTotal(): string
    {
        $total = '0.00';
        foreach ($this->getItems() as $item) {
            $total = bcadd($total, $item->getTotal(), 2);
        }
        return $total;
    }

    public function getSubtotal(): string
    {
        return $this->getTotal(); // In a real app, subtotal might exclude taxes, shipping, etc.
    }

    public function getTotalItems(): int
    {
        $total = 0;
        foreach ($this->getItems() as $item) {
            $total += $item->getQuantity();
        }
        return $total;
    }

    public function isEmpty(): bool
    {
        return $this->items->isEmpty();
    }

    public function clear(): self
    {
        $this->items->clear();
        $this->setUpdatedAt(new \DateTimeImmutable());
        return $this;
    }

    public function findItem(Product $product, ?array $variantData = null): ?CartItem
    {
        foreach ($this->getItems() as $item) {
            if ($item->getProduct() === $product) {
                if ($variantData === null || $item->getVariantData() === $variantData) {
                    return $item;
                }
            }
        }
        
        return null;
    }

    public function addProduct(Product $product, int $quantity = 1, ?array $variantData = null): self
    {
        $existingItem = $this->findItem($product, $variantData);
        
        if ($existingItem) {
            $existingItem->increaseQuantity($quantity);
        } else {
            $cartItem = new CartItem();
            $cartItem->setProduct($product);
            $cartItem->setQuantity($quantity);
            $cartItem->setVariantData($variantData);
            $this->addItem($cartItem);
        }
        
        $this->setUpdatedAt(new \DateTimeImmutable());
        return $this;
    }

    public function removeProduct(Product $product, ?array $variantData = null): self
    {
        $item = $this->findItem($product, $variantData);
        
        if ($item) {
            $this->removeItem($item);
            $this->setUpdatedAt(new \DateTimeImmutable());
        }
        
        return $this;
    }

    public function updateProductQuantity(Product $product, int $quantity, ?array $variantData = null): self
    {
        $item = $this->findItem($product, $variantData);
        
        if ($item) {
            if ($quantity <= 0) {
                $this->removeItem($item);
            } else {
                $item->setQuantity($quantity);
            }
            $this->setUpdatedAt(new \DateTimeImmutable());
        }
        
        return $this;
    }

    public function toOrder(): Order
    {
        $order = new Order();
        $order->setUser($this->getUser());
        $order->setStatus(Order::STATUS_PENDING);
        
        foreach ($this->getItems() as $cartItem) {
            $orderItem = new OrderItem();
            $orderItem->setProduct($cartItem->getProduct());
            $orderItem->setQuantity($cartItem->getQuantity());
            $orderItem->setPrice($cartItem->getPrice());
            $orderItem->setOriginalPrice($cartItem->getOriginalPrice());
            $orderItem->setVariantData($cartItem->getVariantData());
            $orderItem->calculateTotal();
            
            $order->addItem($orderItem);
        }
        
        $order->calculateTotal();
        
        return $order;
    }

    public function __toString(): string
    {
        return 'Cart #' . $this->id;
    }
}
