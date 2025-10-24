<?php

namespace App\Entity;

use App\Repository\PromotionRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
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
        new Get(normalizationContext: ['groups' => ['promotion:read', 'promotion:item:read']]),
        new GetCollection(normalizationContext: ['groups' => ['promotion:read']]),
        new Post(denormalizationContext: ['groups' => ['promotion:write']]),
        new Put(denormalizationContext: ['groups' => ['promotion:write']]),
        new Patch(denormalizationContext: ['groups' => ['promotion:write']]),
        new Delete(),
    ],
    order: ['createdAt' => 'DESC']
)]
#[ORM\Entity(repositoryClass: PromotionRepository::class)]
#[ORM\HasLifecycleCallbacks]
class Promotion
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    #[Groups(['promotion:read', 'order:read'])]
    private ?int $id = null;

    #[ORM\Column(length: 50, unique: true)]
    #[Assert\NotBlank]
    #[Assert\Length(max: 50)]
    #[Groups(['promotion:read', 'promotion:write', 'order:read'])]
    private string $code;

    #[ORM\Column(length: 20)]
    #[Assert\Choice(['percentage', 'fixed', 'free_shipping'])]
    #[Groups(['promotion:read', 'promotion:write', 'order:read'])]
    private string $type = 'percentage';

    #[ORM\Column(type: 'decimal', precision: 10, scale: 2)]
    #[Assert\NotBlank]
    #[Assert\PositiveOrZero]
    #[Groups(['promotion:read', 'promotion:write', 'order:read'])]
    private string $value;

    #[ORM\Column(type: 'decimal', precision: 10, scale: 2, nullable: true)]
    #[Assert\PositiveOrZero]
    #[Groups(['promotion:read', 'promotion:write'])]
    private ?string $minPurchase = null;

    #[ORM\Column(type: 'integer', nullable: true)]
    #[Assert\Positive]
    #[Groups(['promotion:read', 'promotion:write'])]
    private ?int $maxUses = null;

    #[ORM\Column]
    #[Groups(['promotion:read'])]
    private int $usedCount = 0;

    #[ORM\Column(type: 'datetime_immutable')]
    #[Assert\NotBlank]
    #[Groups(['promotion:read', 'promotion:write', 'order:read'])]
    private \DateTimeImmutable $startsAt;

    #[ORM\Column(type: 'datetime_immutable')]
    #[Assert\NotBlank]
    #[Assert\GreaterThan(propertyPath: 'startsAt')]
    #[Groups(['promotion:read', 'promotion:write', 'order:read'])]
    private \DateTimeImmutable $endsAt;

    #[ORM\Column]
    #[Groups(['promotion:read', 'promotion:write'])]
    private bool $isActive = true;

    #[ORM\ManyToMany(targetEntity: Product::class, inversedBy: 'promotions')]
    #[Groups(['promotion:read', 'promotion:write'])]
    private Collection $products;

    #[ORM\ManyToMany(targetEntity: Category::class, inversedBy: 'promotions')]
    #[Groups(['promotion:read', 'promotion:write'])]
    private Collection $categories;

    #[ORM\Column]
    #[Groups(['promotion:read'])]
    private \DateTimeImmutable $createdAt;

    #[ORM\Column]
    #[Groups(['promotion:read'])]
    private \DateTimeImmutable $updatedAt;

    public function __construct()
    {
        $this->products = new ArrayCollection();
        $this->categories = new ArrayCollection();
        $this->createdAt = new \DateTimeImmutable();
        $this->updatedAt = new \DateTimeImmutable();
        $this->startsAt = new \DateTimeImmutable();
        $this->endsAt = (new \DateTimeImmutable())->modify('+1 month');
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

    public function getCode(): string
    {
        return $this->code;
    }

    public function setCode(string $code): self
    {
        $this->code = $code;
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

    public function getValue(): string
    {
        return $this->value;
    }

    public function setValue(string $value): self
    {
        $this->value = $value;
        return $this;
    }

    public function getMinPurchase(): ?string
    {
        return $this->minPurchase;
    }

    public function setMinPurchase(?string $minPurchase): self
    {
        $this->minPurchase = $minPurchase;
        return $this;
    }

    public function getMaxUses(): ?int
    {
        return $this->maxUses;
    }

    public function setMaxUses(?int $maxUses): self
    {
        $this->maxUses = $maxUses;
        return $this;
    }

    public function getUsedCount(): int
    {
        return $this->usedCount;
    }

    public function incrementUsedCount(): self
    {
        $this->usedCount++;
        return $this;
    }

    public function getStartsAt(): \DateTimeImmutable
    {
        return $this->startsAt;
    }

    public function setStartsAt(\DateTimeImmutable $startsAt): self
    {
        $this->startsAt = $startsAt;
        return $this;
    }

    public function getEndsAt(): \DateTimeImmutable
    {
        return $this->endsAt;
    }

    public function setEndsAt(\DateTimeImmutable $endsAt): self
    {
        $this->endsAt = $endsAt;
        return $this;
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

    /**
     * @return Collection|Product[]
     */
    public function getProducts(): Collection
    {
        return $this->products;
    }

    public function addProduct(Product $product): self
    {
        if (!$this->products->contains($product)) {
            $this->products[] = $product;
        }

        return $this;
    }

    public function removeProduct(Product $product): self
    {
        $this->products->removeElement($product);
        return $this;
    }

    /**
     * @return Collection|Category[]
     */
    public function getCategories(): Collection
    {
        return $this->categories;
    }

    public function addCategory(Category $category): self
    {
        if (!$this->categories->contains($category)) {
            $this->categories[] = $category;
        }

        return $this;
    }

    public function removeCategory(Category $category): self
    {
        $this->categories->removeElement($category);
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

    #[Groups(['promotion:read', 'order:read'])]
    public function isValid(): bool
    {
        $now = new \DateTimeImmutable();
        
        if (!$this->isActive) {
            return false;
        }

        if ($now < $this->startsAt || $now > $this->endsAt) {
            return false;
        }

        if ($this->maxUses !== null && $this->usedCount >= $this->maxUses) {
            return false;
        }

        return true;
    }

    #[Groups(['promotion:read'])]
    public function getRemainingUses(): ?int
    {
        if ($this->maxUses === null) {
            return null;
        }

        return max(0, $this->maxUses - $this->usedCount);
    }

    #[Groups(['promotion:read'])]
    public function getDaysRemaining(): int
    {
        $now = new \DateTimeImmutable();
        if ($now > $this->endsAt) {
            return 0;
        }

        $interval = $now->diff($this->endsAt);
        return (int) $interval->format('%a');
    }

    public function calculateDiscount(float $amount): float
    {
        if (!$this->isValid()) {
            return 0;
        }

        if ($this->minPurchase !== null && $amount < (float) $this->minPurchase) {
            return 0;
        }

        if ($this->type === 'percentage') {
            return $amount * ((float) $this->value / 100);
        } elseif ($this->type === 'fixed') {
            return min((float) $this->value, $amount);
        } elseif ($this->type === 'free_shipping') {
            // Le calcul de la livraison se fera ailleurs
            return 0;
        }

        return 0;
    }

    #[Groups(['promotion:read'])]
    public function getDiscountTypeLabel(): string
    {
        return match ($this->type) {
            'percentage' => 'Pourcentage',
            'fixed' => 'Montant fixe',
            'free_shipping' => 'Livraison gratuite',
            default => 'Inconnu',
        };
    }

    public function __toString(): string
    {
        return $this->code . ' (' . $this->getDiscountTypeLabel() . ')';
    }
}