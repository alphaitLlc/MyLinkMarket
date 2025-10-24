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
use ApiPlatform\Metadata\ApiFilter;
use App\Repository\WishlistItemRepository;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Serializer\Annotation\Groups;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity(repositoryClass: WishlistItemRepository::class)]
#[ApiResource(
    operations: [
        new GetCollection(
            normalizationContext: ['groups' => ['wishlist_item:read:collection']],
            security: "is_granted('ROLE_USER')",
            order: ['addedAt' => 'DESC']
        ),
        new Get(
            normalizationContext: ['groups' => ['wishlist_item:read']],
            security: "is_granted('ROLE_ADMIN') or (is_granted('ROLE_USER') and object.getWishlist().getUser() == user)"
        ),
        new Post(
            denormalizationContext: ['groups' => ['wishlist_item:write']],
            normalizationContext: ['groups' => ['wishlist_item:read']],
            security: "is_granted('ROLE_USER')",
            validationContext: ['groups' => ['wishlist_item:write']]
        ),
        new Put(
            denormalizationContext: ['groups' => ['wishlist_item:update']],
            normalizationContext: ['groups' => ['wishlist_item:read']],
            security: "is_granted('ROLE_ADMIN') or (is_granted('ROLE_USER') and object.getWishlist().getUser() == user)"
        ),
        new Patch(
            denormalizationContext: ['groups' => ['wishlist_item:update']],
            normalizationContext: ['groups' => ['wishlist_item:read']],
            security: "is_granted('ROLE_ADMIN') or (is_granted('ROLE_USER') and object.getWishlist().getUser() == user)"
        ),
        new Delete(
            security: "is_granted('ROLE_ADMIN') or (is_granted('ROLE_USER') and object.getWishlist().getUser() == user)"
        )
    ],
    normalizationContext: ['groups' => ['wishlist_item:read']],
    denormalizationContext: ['groups' => ['wishlist_item:write']]
)]
#[ApiFilter(SearchFilter::class, properties: [
    'wishlist.id' => 'exact',
    'wishlist.user.id' => 'exact',
    'product.id' => 'exact',
    'product.name' => 'partial',
])]
#[ApiFilter(OrderFilter::class, properties: ['addedAt', 'quantity', 'product.price'])]
class WishlistItem
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    #[Groups(['wishlist_item:read', 'wishlist_item:read:collection', 'wishlist:read'])]
    private ?int $id = null;

    #[ORM\ManyToOne(targetEntity: Wishlist::class, inversedBy: 'items')]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    #[Assert\NotNull(groups: ['wishlist_item:write'])]
    #[Groups(['wishlist_item:read', 'wishlist_item:write'])]
    private Wishlist $wishlist;

    #[ORM\ManyToOne(targetEntity: Product::class)]
    #[ORM\JoinColumn(nullable: false)]
    #[Assert\NotNull(groups: ['wishlist_item:write'])]
    #[Groups(['wishlist_item:read', 'wishlist_item:read:collection', 'wishlist_item:write', 'wishlist_item:update', 'wishlist:read'])]
    private Product $product;

    #[ORM\Column(type: 'integer')]
    #[Assert\NotNull(groups: ['wishlist_item:write'])]
    #[Assert\Positive(groups: ['wishlist_item:write'])]
    #[Assert\LessThanOrEqual(100, groups: ['wishlist_item:write'])]
    #[Groups(['wishlist_item:read', 'wishlist_item:read:collection', 'wishlist_item:write', 'wishlist_item:update', 'wishlist:read'])]
    private int $quantity = 1;

    #[ORM\Column(type: 'json', nullable: true)]
    #[Groups(['wishlist_item:read', 'wishlist_item:write', 'wishlist_item:update', 'wishlist:read'])]
    private ?array $variantData = null;

    #[ORM\Column(type: 'text', nullable: true)]
    #[Assert\Length(
        max: 500,
        groups: ['wishlist_item:write']
    )]
    #[Groups(['wishlist_item:read', 'wishlist_item:write', 'wishlist_item:update', 'wishlist:read'])]
    private ?string $note = null;

    #[ORM\Column(type: 'datetime_immutable')]
    #[Groups(['wishlist_item:read', 'wishlist_item:read:collection', 'wishlist:read'])]
    private \DateTimeImmutable $addedAt;

    #[ORM\Column(type: 'integer', options: ['default' => 1])]
    #[Assert\Choice(
        choices: [1, 2, 3, 4, 5],
        groups: ['wishlist_item:write']
    )]
    #[Groups(['wishlist_item:read', 'wishlist_item:write', 'wishlist_item:update', 'wishlist:read'])]
    private int $priority = 1;

    #[ORM\Column(type: 'boolean', options: ['default' => false])]
    #[Groups(['wishlist_item:read', 'wishlist_item:write', 'wishlist_item:update', 'wishlist:read'])]
    private bool $reserved = false;

    #[ORM\Column(type: 'string', length: 255, nullable: true)]
    #[Groups(['wishlist_item:read', 'wishlist_item:write', 'wishlist_item:update'])]
    private ?string $reservedBy = null;

    public function __construct()
    {
        $this->addedAt = new \DateTimeImmutable();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getWishlist(): Wishlist
    {
        return $this->wishlist;
    }

    public function setWishlist(Wishlist $wishlist): self
    {
        $this->wishlist = $wishlist;
        return $this;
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

    public function getQuantity(): int
    {
        return $this->quantity;
    }

    public function setQuantity(int $quantity): self
    {
        $this->quantity = max(1, min(100, $quantity));
        return $this;
    }

    public function getVariantData(): ?array
    {
        return $this->variantData;
    }

    public function setVariantData(?array $variantData): self
    {
        $this->variantData = $variantData;
        return $this;
    }

    public function getNote(): ?string
    {
        return $this->note;
    }

    public function setNote(?string $note): self
    {
        $this->note = $note;
        return $this;
    }

    public function getAddedAt(): \DateTimeImmutable
    {
        return $this->addedAt;
    }

    public function getPriority(): int
    {
        return $this->priority;
    }

    public function setPriority(int $priority): self
    {
        $this->priority = max(1, min(5, $priority));
        return $this;
    }

    public function isReserved(): bool
    {
        return $this->reserved;
    }

    public function setReserved(bool $reserved): self
    {
        $this->reserved = $reserved;
        if (!$reserved) {
            $this->reservedBy = null;
        }
        return $this;
    }

    public function getReservedBy(): ?string
    {
        return $this->reservedBy;
    }

    public function setReservedBy(?string $reservedBy): self
    {
        $this->reservedBy = $reservedBy;
        if ($reservedBy) {
            $this->reserved = true;
        }
        return $this;
    }

    // Business Logic Methods
    // ======================

    public function getSubtotal(): float
    {
        return $this->product->getPrice() * $this->quantity;
    }

    public function increaseQuantity(int $amount = 1): self
    {
        $this->quantity = min(100, $this->quantity + max(1, $amount));
        return $this;
    }

    public function decreaseQuantity(int $amount = 1): self
    {
        $this->quantity = max(1, $this->quantity - max(1, $amount));
        return $this;
    }

    public function reserve(string $reservedBy): self
    {
        $this->reserved = true;
        $this->reservedBy = $reservedBy;
        return $this;
    }

    public function unreserve(): self
    {
        $this->reserved = false;
        $this->reservedBy = null;
        return $this;
    }

    public function isAvailable(): bool
    {
        return !$this->reserved && $this->product->isAvailable();
    }

    // API Calculated Properties
    // ========================

    #[Groups(['wishlist_item:read', 'wishlist_item:read:collection', 'wishlist:read'])]
    public function getSubtotalFormatted(): string
    {
        return number_format($this->getSubtotal(), 2, ',', ' ') . ' €';
    }

    #[Groups(['wishlist_item:read', 'wishlist_item:read:collection', 'wishlist:read'])]
    public function getPriorityLabel(): string
    {
        $labels = [
            1 => 'Faible',
            2 => 'Moyenne',
            3 => 'Importante',
            4 => 'Élevée',
            5 => 'Urgente'
        ];

        return $labels[$this->priority] ?? 'Inconnue';
    }

    #[Groups(['wishlist_item:read', 'wishlist_item:read:collection', 'wishlist:read'])]
    public function getTimeAgo(): string
    {
        $now = new \DateTimeImmutable();
        $interval = $now->diff($this->addedAt);

        if ($interval->y > 0) return $interval->y . ' an(s)';
        if ($interval->m > 0) return $interval->m . ' mois';
        if ($interval->d > 0) return $interval->d . ' jour(s)';
        if ($interval->h > 0) return $interval->h . ' heure(s)';
        if ($interval->i > 0) return $interval->i . ' minute(s)';
        
        return 'à l\'instant';
    }

    #[Groups(['wishlist_item:read', 'wishlist_item:read:collection'])]
    public function getWishlistId(): ?int
    {
        return $this->wishlist->getId();
    }

    #[Groups(['wishlist_item:read', 'wishlist_item:read:collection'])]
    public function getWishlistName(): ?string
    {
        return $this->wishlist->getName();
    }

    #[Groups(['wishlist_item:read', 'wishlist_item:read:collection'])]
    public function getProductName(): ?string
    {
        return $this->product->getName();
    }

    #[Groups(['wishlist_item:read', 'wishlist_item:read:collection'])]
    public function getProductPrice(): ?float
    {
        return $this->product->getPrice();
    }

    #[Groups(['wishlist_item:read', 'wishlist_item:read:collection'])]
    public function getProductImage(): ?string
    {
        return $this->product->getMainImage();
    }

    public function __toString(): string
    {
        return sprintf(
            '%s x%d dans %s',
            $this->product->getName(),
            $this->quantity,
            $this->wishlist->getName()
        );
    }
}