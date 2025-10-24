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
use ApiPlatform\Doctrine\Orm\Filter\OrderFilter;
use ApiPlatform\Doctrine\Orm\Filter\DateFilter;
use ApiPlatform\Metadata\ApiFilter;
use App\Repository\OrderRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Serializer\Annotation\Groups;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity(repositoryClass: OrderRepository::class)]
#[ORM\Table(name: '`order`')]
#[ApiResource(
    operations: [
        new GetCollection(
            normalizationContext: ['groups' => ['order:read:collection']],
            security: "is_granted('ROLE_ADMIN') or (is_granted('ROLE_USER') and object.getUser() == user)"
        ),
        new Get(
            normalizationContext: ['groups' => ['order:read']],
            security: "is_granted('ROLE_ADMIN') or (is_granted('ROLE_USER') and object.getUser() == user)"
        ),
        new Post(
            denormalizationContext: ['groups' => ['order:write']],
            normalizationContext: ['groups' => ['order:read']],
            security: "is_granted('ROLE_USER')"
        ),
        new Put(
            denormalizationContext: ['groups' => ['order:update']],
            normalizationContext: ['groups' => ['order:read']],
            security: "is_granted('ROLE_ADMIN') or (is_granted('ROLE_USER') and object.getUser() == user and object.getStatus() in ['cart', 'pending'])"
        ),
        new Patch(
            denormalizationContext: ['groups' => ['order:update']],
            normalizationContext: ['groups' => ['order:read']],
            security: "is_granted('ROLE_ADMIN') or (is_granted('ROLE_USER') and object.getUser() == user and object.getStatus() in ['cart', 'pending'])"
        ),
        new Delete(
            security: "is_granted('ROLE_ADMIN') or (is_granted('ROLE_USER') and object.getUser() == user and object.getStatus() in ['cart', 'pending'])"
        )
    ],
    normalizationContext: ['groups' => ['order:read']],
    denormalizationContext: ['groups' => ['order:write']]
)]
#[ApiFilter(SearchFilter::class, properties: [
    'orderNumber' => 'partial',
    'status' => 'exact',
    'user.id' => 'exact',
    'user.email' => 'partial'
])]
#[ApiFilter(OrderFilter::class, properties: ['createdAt', 'total'])]
#[ApiFilter(DateFilter::class, properties: ['createdAt'])]
class Order
{
    public const STATUS_CART = 'cart';
    public const STATUS_PENDING = 'pending';
    public const STATUS_PROCESSING = 'processing';
    public const STATUS_SHIPPED = 'shipped';
    public const STATUS_DELIVERED = 'delivered';
    public const STATUS_CANCELLED = 'cancelled';
    public const STATUS_REFUNDED = 'refunded';
    
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    #[Groups(['order:read', 'order:read:collection'])]
    private ?int $id = null;

    #[ORM\Column(type: 'string', length: 20, unique: true)]
    #[Groups(['order:read', 'order:read:collection'])]
    private string $orderNumber;

    #[ORM\ManyToOne(targetEntity: User::class, inversedBy: 'orders')]
    #[ORM\JoinColumn(nullable: false)]
    #[Assert\NotNull]
    #[Groups(['order:read', 'order:read:collection'])]
    private User $user;

    #[ORM\Column(type: 'string', length: 50)]
    #[Assert\Choice([
        self::STATUS_CART, 
        self::STATUS_PENDING, 
        self::STATUS_PROCESSING, 
        self::STATUS_SHIPPED, 
        self::STATUS_DELIVERED, 
        self::STATUS_CANCELLED,
        self::STATUS_REFUNDED
    ])]
    #[Groups(['order:read', 'order:read:collection', 'order:update'])]
    private string $status = self::STATUS_CART;

    #[ORM\Column(type: 'decimal', precision: 10, scale: 2)]
    #[Groups(['order:read', 'order:read:collection'])]
    private string $total = '0.00';

    #[ORM\Column(type: 'decimal', precision: 10, scale: 2)]
    #[Groups(['order:read', 'order:read:collection'])]
    private string $subtotal = '0.00';

    #[ORM\Column(type: 'decimal', precision: 10, scale: 2, nullable: true)]
    #[Groups(['order:read', 'order:read:collection'])]
    private ?string $shippingCost = '0.00';

    #[ORM\Column(type: 'decimal', precision: 10, scale: 2, nullable: true)]
    #[Groups(['order:read', 'order:read:collection'])]
    private ?string $taxAmount = '0.00';

    #[ORM\Column(type: 'decimal', precision: 10, scale: 2, nullable: true)]
    #[Groups(['order:read', 'order:read:collection'])]
    private ?string $discountAmount = '0.00';

    #[ORM\Column(type: 'datetime_immutable')]
    #[Groups(['order:read', 'order:read:collection'])]
    private \DateTimeImmutable $createdAt;

    #[ORM\Column(type: 'datetime_immutable', nullable: true)]
    #[Groups(['order:read'])]
    private ?\DateTimeImmutable $updatedAt = null;

    #[ORM\Column(type: 'datetime_immutable', nullable: true)]
    #[Groups(['order:read'])]
    private ?\DateTimeImmutable $completedAt = null;

    #[ORM\Column(type: 'datetime_immutable', nullable: true)]
    #[Groups(['order:read'])]
    private ?\DateTimeImmutable $cancelledAt = null;

    #[ORM\OneToMany(mappedBy: 'order', targetEntity: OrderItem::class, cascade: ['persist', 'remove'], orphanRemoval: true)]
    #[Groups(['order:read', 'order:write'])]
    private Collection $items;

    #[ORM\OneToOne(targetEntity: Payment::class, mappedBy: 'order', cascade: ['persist'])]
    #[Groups(['order:read'])]
    private ?Payment $payment = null;

    #[ORM\OneToOne(targetEntity: Address::class, cascade: ['persist'])]
    #[Groups(['order:read', 'order:write'])]
    private ?Address $shippingAddress = null;

    #[ORM\OneToOne(targetEntity: Address::class, cascade: ['persist'])]
    #[Groups(['order:read', 'order:write'])]
    private ?Address $billingAddress = null;

    #[ORM\Column(type: 'text', nullable: true)]
    #[Groups(['order:read', 'order:update'])]
    private ?string $notes = null;

    #[ORM\Column(type: 'json', nullable: true)]
    #[Groups(['order:read'])]
    private ?array $metadata = null;

    public function __construct()
    {
        $this->createdAt = new \DateTimeImmutable();
        $this->items = new ArrayCollection();
        $this->orderNumber = 'ORD-' . strtoupper(uniqid());
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getOrderNumber(): string
    {
        return $this->orderNumber;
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

    public function getStatus(): string
    {
        return $this->status;
    }

    public function setStatus(string $status): self
    {
        $this->status = $status;
        $this->updatedAt = new \DateTimeImmutable();

        // Mettre à jour les timestamps en fonction du statut
        if ($status === self::STATUS_DELIVERED && !$this->completedAt) {
            $this->completedAt = new \DateTimeImmutable();
        } elseif ($status === self::STATUS_CANCELLED && !$this->cancelledAt) {
            $this->cancelledAt = new \DateTimeImmutable();
        }

        return $this;
    }

    public function getTotal(): string
    {
        return $this->total;
    }

    public function calculateTotal(): self
    {
        $subtotal = '0.00';
        foreach ($this->getItems() as $item) {
            $subtotal = bcadd($subtotal, $item->getTotal(), 2);
        }

        $this->subtotal = $subtotal;

        // Calculer le total final
        $total = $subtotal;
        
        if ($this->shippingCost) {
            $total = bcadd($total, $this->shippingCost, 2);
        }
        
        if ($this->taxAmount) {
            $total = bcadd($total, $this->taxAmount, 2);
        }
        
        if ($this->discountAmount) {
            $total = bcsub($total, $this->discountAmount, 2);
        }

        $this->total = max('0.00', $total);
        $this->updatedAt = new \DateTimeImmutable();

        return $this;
    }

    public function getSubtotal(): string
    {
        return $this->subtotal;
    }

    public function getShippingCost(): ?string
    {
        return $this->shippingCost;
    }

    public function setShippingCost(?string $shippingCost): self
    {
        $this->shippingCost = $shippingCost;
        $this->calculateTotal();
        return $this;
    }

    public function getTaxAmount(): ?string
    {
        return $this->taxAmount;
    }

    public function setTaxAmount(?string $taxAmount): self
    {
        $this->taxAmount = $taxAmount;
        $this->calculateTotal();
        return $this;
    }

    public function getDiscountAmount(): ?string
    {
        return $this->discountAmount;
    }

    public function setDiscountAmount(?string $discountAmount): self
    {
        $this->discountAmount = $discountAmount;
        $this->calculateTotal();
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

    public function getCompletedAt(): ?\DateTimeImmutable
    {
        return $this->completedAt;
    }

    public function getCancelledAt(): ?\DateTimeImmutable
    {
        return $this->cancelledAt;
    }

    /**
     * @return Collection|OrderItem[]
     */
    public function getItems(): Collection
    {
        return $this->items;
    }

    public function addItem(OrderItem $item): self
    {
        if (!$this->items->contains($item)) {
            $this->items[] = $item;
            $item->setOrder($this);
        }
        $this->calculateTotal();
        return $this;
    }

    public function removeItem(OrderItem $item): self
    {
        if ($this->items->removeElement($item)) {
            if ($item->getOrder() === $this) {
                $item->setOrder(null);
            }
        }
        $this->calculateTotal();
        return $this;
    }

    public function getPayment(): ?Payment
    {
        return $this->payment;
    }

    public function setPayment(?Payment $payment): self
    {
        $this->payment = $payment;
        if ($payment && $payment->getOrder() !== $this) {
            $payment->setOrder($this);
        }
        return $this;
    }

    public function getShippingAddress(): ?Address
    {
        return $this->shippingAddress;
    }

    public function setShippingAddress(?Address $shippingAddress): self
    {
        $this->shippingAddress = $shippingAddress;
        return $this;
    }

    public function getBillingAddress(): ?Address
    {
        return $this->billingAddress;
    }

    public function setBillingAddress(?Address $billingAddress): self
    {
        $this->billingAddress = $billingAddress;
        return $this;
    }

    public function getNotes(): ?string
    {
        return $this->notes;
    }

    public function setNotes(?string $notes): self
    {
        $this->notes = $notes;
        return $this;
    }

    public function getMetadata(): ?array
    {
        return $this->metadata;
    }

    public function setMetadata(?array $metadata): self
    {
        $this->metadata = $metadata;
        return $this;
    }

    #[Groups(['order:read', 'order:read:collection'])]
    public function getTotalItems(): int
    {
        $total = 0;
        foreach ($this->getItems() as $item) {
            $total += $item->getQuantity();
        }
        return $total;
    }

    #[Groups(['order:read', 'order:read:collection'])]
    public function isEmpty(): bool
    {
        return $this->items->isEmpty();
    }

    #[Groups(['order:read', 'order:read:collection'])]
    public function isModifiable(): bool
    {
        return in_array($this->status, [self::STATUS_CART, self::STATUS_PENDING]);
    }
    
    // Alias for backward compatibility
    public function canBeModified(): bool
    {
        return $this->isModifiable();
    }

    #[Groups(['order:read', 'order:read:collection'])]
    public function isPaid(): bool
    {
        return $this->payment && $this->payment->isSuccessful();
    }

    #[Groups(['order:read', 'order:read:collection'])]
    public function getStatusLabel(): string
    {
        return match($this->status) {
            self::STATUS_CART => 'Panier',
            self::STATUS_PENDING => 'En attente',
            self::STATUS_PROCESSING => 'En traitement',
            self::STATUS_SHIPPED => 'Expédié',
            self::STATUS_DELIVERED => 'Livré',
            self::STATUS_CANCELLED => 'Annulé',
            self::STATUS_REFUNDED => 'Remboursé',
            default => $this->status
        };
    }

    public function __toString(): string
    {
        return 'Commande #' . $this->orderNumber;
    }
}