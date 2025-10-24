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
use App\Repository\WishlistRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Serializer\Annotation\Groups;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity(repositoryClass: WishlistRepository::class)]
#[ApiResource(
    operations: [
        new GetCollection(
            normalizationContext: ['groups' => ['wishlist:read:collection']],
            security: "is_granted('ROLE_USER')",
            order: ['updatedAt' => 'DESC']
        ),
        new Get(
            normalizationContext: ['groups' => ['wishlist:read']],
            security: "is_granted('ROLE_ADMIN') or (is_granted('ROLE_USER') and object.getUser() == user)"
        ),
        new Post(
            denormalizationContext: ['groups' => ['wishlist:write']],
            normalizationContext: ['groups' => ['wishlist:read']],
            security: "is_granted('ROLE_USER')",
            validationContext: ['groups' => ['wishlist:write']]
        ),
        new Put(
            denormalizationContext: ['groups' => ['wishlist:update']],
            normalizationContext: ['groups' => ['wishlist:read']],
            security: "is_granted('ROLE_ADMIN') or (is_granted('ROLE_USER') and object.getUser() == user)"
        ),
        new Patch(
            denormalizationContext: ['groups' => ['wishlist:update']],
            normalizationContext: ['groups' => ['wishlist:read']],
            security: "is_granted('ROLE_ADMIN') or (is_granted('ROLE_USER') and object.getUser() == user)"
        ),
        new Delete(
            security: "is_granted('ROLE_ADMIN') or (is_granted('ROLE_USER') and object.getUser() == user)"
        )
    ],
    normalizationContext: ['groups' => ['wishlist:read']],
    denormalizationContext: ['groups' => ['wishlist:write']]
)]
#[ApiFilter(SearchFilter::class, properties: [
    'user.id' => 'exact',
    'user.email' => 'partial',
    'name' => 'partial',
    'isDefault' => 'exact',
    'isPrivate' => 'exact',
])]
#[ApiFilter(OrderFilter::class, properties: ['createdAt', 'updatedAt', 'name'])]
class Wishlist
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    #[Groups(['wishlist:read', 'wishlist:read:collection'])]
    private ?int $id = null;

    #[ORM\ManyToOne(targetEntity: User::class, inversedBy: 'wishlists')]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    #[Assert\NotNull(groups: ['wishlist:write'])]
    #[Groups(['wishlist:read', 'wishlist:read:collection'])]
    private User $user;

    #[ORM\Column(length: 100)]
    #[Assert\NotBlank(groups: ['wishlist:write'])]
    #[Assert\Length(
        min: 2,
        max: 100,
        groups: ['wishlist:write']
    )]
    #[Groups(['wishlist:read', 'wishlist:read:collection', 'wishlist:write', 'wishlist:update'])]
    private string $name = 'Ma liste de souhaits';

    #[ORM\OneToMany(mappedBy: 'wishlist', targetEntity: WishlistItem::class, cascade: ['persist', 'remove'], orphanRemoval: true)]
    #[Groups(['wishlist:read'])]
    private Collection $items;

    #[ORM\Column(type: 'boolean', options: ['default' => false])]
    #[Groups(['wishlist:read', 'wishlist:read:collection', 'wishlist:write', 'wishlist:update'])]
    private bool $isDefault = false;

    #[ORM\Column(type: 'boolean', options: ['default' => false])]
    #[Groups(['wishlist:read', 'wishlist:read:collection', 'wishlist:write', 'wishlist:update'])]
    private bool $isPrivate = true;

    #[ORM\Column(type: 'datetime_immutable')]
    #[Groups(['wishlist:read', 'wishlist:read:collection'])]
    private \DateTimeImmutable $createdAt;

    #[ORM\Column(type: 'datetime_immutable')]
    #[Groups(['wishlist:read', 'wishlist:read:collection'])]
    private \DateTimeImmutable $updatedAt;

    #[ORM\Column(type: 'text', nullable: true)]
    #[Groups(['wishlist:read', 'wishlist:write', 'wishlist:update'])]
    private ?string $description = null;

    public function __construct()
    {
        $this->items = new ArrayCollection();
        $this->createdAt = new \DateTimeImmutable();
        $this->updatedAt = new \DateTimeImmutable();
    }

    public function getId(): ?int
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

    public function getName(): string
    {
        return $this->name;
    }

    public function setName(string $name): self
    {
        $this->name = $name;
        $this->updatedAt = new \DateTimeImmutable();
        return $this;
    }

    /**
     * @return Collection|WishlistItem[]
     */
    public function getItems(): Collection
    {
        return $this->items;
    }

    public function addItem(WishlistItem $item): self
    {
        if (!$this->items->contains($item)) {
            $this->items[] = $item;
            $item->setWishlist($this);
            $this->updatedAt = new \DateTimeImmutable();
        }

        return $this;
    }

    public function removeItem(WishlistItem $item): self
    {
        if ($this->items->removeElement($item)) {
            if ($item->getWishlist() === $this) {
                $item->setWishlist(null);
            }
            $this->updatedAt = new \DateTimeImmutable();
        }

        return $this;
    }

    public function hasProduct(Product $product): bool
    {
        foreach ($this->items as $item) {
            if ($item->getProduct() === $product) {
                return true;
            }
        }
        return false;
    }

    public function isDefault(): bool
    {
        return $this->isDefault;
    }

    public function setIsDefault(bool $isDefault): self
    {
        $this->isDefault = $isDefault;
        $this->updatedAt = new \DateTimeImmutable();
        return $this;
    }

    public function isPrivate(): bool
    {
        return $this->isPrivate;
    }

    public function setIsPrivate(bool $isPrivate): self
    {
        $this->isPrivate = $isPrivate;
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

    public function setUpdatedAt(\DateTimeImmutable $updatedAt): self
    {
        $this->updatedAt = $updatedAt;
        return $this;
    }

    public function getDescription(): ?string
    {
        return $this->description;
    }

    public function setDescription(?string $description): self
    {
        $this->description = $description;
        $this->updatedAt = new \DateTimeImmutable();
        return $this;
    }

    // Business Logic Methods
    // ======================

    public function clearItems(): self
    {
        $this->items->clear();
        $this->updatedAt = new \DateTimeImmutable();
        return $this;
    }

    public function getItemsCount(): int
    {
        return $this->items->count();
    }

    public function getTotalEstimatedValue(): float
    {
        $total = 0;
        foreach ($this->items as $item) {
            if ($item->getProduct() && $item->getProduct()->getPrice()) {
                $total += $item->getProduct()->getPrice();
            }
        }
        return $total;
    }

    // API Calculated Properties
    // ========================

    #[Groups(['wishlist:read', 'wishlist:read:collection'])]
    public function getUserId(): ?int
    {
        return $this->user->getId();
    }

    #[Groups(['wishlist:read', 'wishlist:read:collection'])]
    public function getUserEmail(): ?string
    {
        return $this->user->getEmail();
    }

    #[Groups(['wishlist:read', 'wishlist:read:collection'])]
    public function getItemsCountDisplay(): string
    {
        $count = $this->getItemsCount();
        return $count . ' ' . ($count === 1 ? 'article' : 'articles');
    }

    #[Groups(['wishlist:read', 'wishlist:read:collection'])]
    public function getTotalValueFormatted(): string
    {
        return number_format($this->getTotalEstimatedValue(), 2, ',', ' ') . ' €';
    }

    #[Groups(['wishlist:read', 'wishlist:read:collection'])]
    public function getTimeAgo(): string
    {
        $now = new \DateTimeImmutable();
        $interval = $now->diff($this->updatedAt);

        if ($interval->y > 0) return $interval->y . ' an(s)';
        if ($interval->m > 0) return $interval->m . ' mois';
        if ($interval->d > 0) return $interval->d . ' jour(s)';
        if ($interval->h > 0) return $interval->h . ' heure(s)';
        if ($interval->i > 0) return $interval->i . ' minute(s)';
        
        return 'à l\'instant';
    }

    #[Groups(['wishlist:read', 'wishlist:read:collection'])]
    public function isRecentlyUpdated(): bool
    {
        return $this->updatedAt > new \DateTimeImmutable('-1 hour');
    }

    public function __toString(): string
    {
        return $this->name;
    }
}