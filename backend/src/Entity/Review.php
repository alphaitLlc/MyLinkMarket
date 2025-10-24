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
use ApiPlatform\Doctrine\Orm\Filter\RangeFilter;
use ApiPlatform\Doctrine\Orm\Filter\DateFilter;
use ApiPlatform\Doctrine\Orm\Filter\BooleanFilter;
use ApiPlatform\Metadata\ApiFilter;
use App\Repository\ReviewRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Serializer\Annotation\Groups;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity(repositoryClass: ReviewRepository::class)]
#[ApiResource(
    operations: [
        new GetCollection(
            normalizationContext: ['groups' => ['review:read:collection']],
            security: "is_granted('ROLE_ADMIN') or is_granted('ROLE_MODERATOR') or object.getProduct().isVisible()"
        ),
        new Get(
            normalizationContext: ['groups' => ['review:read']],
            security: "is_granted('ROLE_ADMIN') or is_granted('ROLE_MODERATOR') or (object.isApproved() and object.getProduct().isVisible())"
        ),
        new Post(
            denormalizationContext: ['groups' => ['review:write']],
            normalizationContext: ['groups' => ['review:read']],
            security: "is_granted('ROLE_USER')",
            securityMessage: "Seuls les utilisateurs connectés peuvent créer des avis."
        ),
        new Put(
            denormalizationContext: ['groups' => ['review:update']],
            normalizationContext: ['groups' => ['review:read']],
            security: "is_granted('ROLE_ADMIN') or is_granted('ROLE_MODERATOR') or (is_granted('ROLE_USER') and object.getUser() == user and !object.isApproved())"
        ),
        new Patch(
            denormalizationContext: ['groups' => ['review:update']],
            normalizationContext: ['groups' => ['review:read']],
            security: "is_granted('ROLE_ADMIN') or is_granted('ROLE_MODERATOR') or (is_granted('ROLE_USER') and object.getUser() == user and !object.isApproved())"
        ),
        new Delete(
            security: "is_granted('ROLE_ADMIN') or is_granted('ROLE_MODERATOR') or (is_granted('ROLE_USER') and object.getUser() == user and !object.isApproved())"
        )
    ],
    normalizationContext: ['groups' => ['review:read']],
    denormalizationContext: ['groups' => ['review:write']]
)]
#[ApiFilter(SearchFilter::class, properties: [
    'user.id' => 'exact',
    'user.email' => 'partial',
    'product.id' => 'exact',
    'product.name' => 'partial',
    'comment' => 'partial'
])]
#[ApiFilter(OrderFilter::class, properties: [
    'createdAt', 
    'updatedAt', 
    'rating', 
    'likes', 
    'dislikes',
    'helpfulScore'
])]
#[ApiFilter(RangeFilter::class, properties: ['rating'])]
#[ApiFilter(DateFilter::class, properties: ['createdAt', 'updatedAt'])]
#[ApiFilter(BooleanFilter::class, properties: ['isVerifiedPurchase', 'isApproved'])]
class Review
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    #[Groups(['review:read', 'review:read:collection', 'product:read'])]
    private ?int $id = null;

    #[ORM\ManyToOne(targetEntity: User::class, inversedBy: 'reviews')]
    #[ORM\JoinColumn(nullable: false)]
    #[Groups(['review:read', 'review:read:collection'])]
    private User $user;

    #[ORM\ManyToOne(targetEntity: Product::class, inversedBy: 'reviews')]
    #[ORM\JoinColumn(nullable: false)]
    #[Groups(['review:read', 'review:read:collection', 'review:write'])]
    private Product $product;

    #[ORM\Column(type: 'smallint')]
    #[Assert\Range(min: 1, max: 5)]
    #[Groups(['review:read', 'review:read:collection', 'review:write', 'review:update', 'product:read'])]
    private int $rating = 5;

    #[ORM\Column(type: 'text')]
    #[Assert\NotBlank]
    #[Assert\Length(min: 10, max: 2000)]
    #[Groups(['review:read', 'review:read:collection', 'review:write', 'review:update'])]
    private string $comment;

    #[ORM\Column(type: 'json', nullable: true)]
    #[Groups(['review:read', 'review:write', 'review:update'])]
    private ?array $images = [];

    #[ORM\Column(type: 'integer', options: ['default' => 0])]
    #[Groups(['review:read', 'review:read:collection'])]
    private int $likes = 0;

    #[ORM\Column(type: 'integer', options: ['default' => 0])]
    #[Groups(['review:read', 'review:read:collection'])]
    private int $dislikes = 0;

    #[ORM\Column(type: 'boolean', options: ['default' => false])]
    #[Groups(['review:read', 'review:read:collection'])]
    private bool $isVerifiedPurchase = false;

    #[ORM\Column(type: 'boolean', options: ['default' => false])]
    #[Groups(['review:read', 'review:read:collection'])]
    private bool $isApproved = false;

    #[ORM\Column(type: 'datetime_immutable')]
    #[Groups(['review:read', 'review:read:collection'])]
    private \DateTimeImmutable $createdAt;

    #[ORM\Column(type: 'datetime_immutable')]
    #[Groups(['review:read'])]
    private \DateTimeImmutable $updatedAt;

    #[ORM\OneToMany(mappedBy: 'review', targetEntity: ReviewHelpfulVote::class, cascade: ['persist', 'remove'])]
    private Collection $helpfulVotes;

    public function __construct()
    {
        $this->createdAt = new \DateTimeImmutable();
        $this->updatedAt = new \DateTimeImmutable();
        $this->helpfulVotes = new ArrayCollection();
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

    public function getProduct(): Product
    {
        return $this->product;
    }

    public function setProduct(Product $product): self
    {
        $this->product = $product;
        return $this;
    }

    public function getRating(): int
    {
        return $this->rating;
    }

    public function setRating(int $rating): self
    {
        $this->rating = max(1, min(5, $rating));
        return $this;
    }

    public function getComment(): string
    {
        return $this->comment;
    }

    public function setComment(string $comment): self
    {
        $this->comment = $comment;
        return $this;
    }

    public function getImages(): ?array
    {
        return $this->images;
    }

    public function setImages(?array $images): self
    {
        $this->images = $images;
        return $this;
    }

    public function addImage(string $image): self
    {
        if (!in_array($image, $this->images, true)) {
            $this->images[] = $image;
        }
        return $this;
    }

    public function removeImage(string $image): self
    {
        if (($key = array_search($image, $this->images, true)) !== false) {
            unset($this->images[$key]);
            $this->images = array_values($this->images);
        }
        return $this;
    }

    public function getLikes(): int
    {
        return $this->likes;
    }

    public function setLikes(int $likes): self
    {
        $this->likes = max(0, $likes);
        return $this;
    }

    public function incrementLikes(): self
    {
        $this->likes++;
        return $this;
    }

    public function getDislikes(): int
    {
        return $this->dislikes;
    }

    public function setDislikes(int $dislikes): self
    {
        $this->dislikes = max(0, $dislikes);
        return $this;
    }

    public function incrementDislikes(): self
    {
        $this->dislikes++;
        return $this;
    }

    public function isVerifiedPurchase(): bool
    {
        return $this->isVerifiedPurchase;
    }

    public function setIsVerifiedPurchase(bool $isVerifiedPurchase): self
    {
        $this->isVerifiedPurchase = $isVerifiedPurchase;
        return $this;
    }

    public function isApproved(): bool
    {
        return $this->isApproved;
    }

    public function setIsApproved(bool $isApproved): self
    {
        $this->isApproved = $isApproved;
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

    /**
     * @return Collection|ReviewHelpfulVote[]
     */
    public function getHelpfulVotes(): Collection
    {
        return $this->helpfulVotes;
    }

    public function addHelpfulVote(ReviewHelpfulVote $helpfulVote): self
    {
        if (!$this->helpfulVotes->contains($helpfulVote)) {
            $this->helpfulVotes[] = $helpfulVote;
            $helpfulVote->setReview($this);
        }

        return $this;
    }

    public function removeHelpfulVote(ReviewHelpfulVote $helpfulVote): self
    {
        if ($this->helpfulVotes->removeElement($helpfulVote)) {
            if ($helpfulVote->getReview() === $this) {
                $helpfulVote->setReview(null);
            }
        }

        return $this;
    }

    #[Groups(['review:read', 'review:read:collection', 'product:read'])]
    public function getHelpfulScore(): int
    {
        return $this->likes - $this->dislikes;
    }

    #[Groups(['review:read', 'review:read:collection'])]
    public function getAuthorName(): string
    {
        return $this->user->getFullName() ?? $this->user->getEmail();
    }

    #[Groups(['review:read', 'review:read:collection'])]
    public function hasImages(): bool
    {
        return !empty($this->images);
    }

    #[Groups(['review:read', 'review:read:collection'])]
    public function isModifiable(): bool
    {
        return !$this->isApproved;
    }
    
    // Alias for backward compatibility
    public function canBeModified(): bool
    {
        return $this->isModifiable();
    }

    #[Groups(['review:read', 'review:read:collection'])]
    public function getStatus(): string
    {
        return $this->isApproved ? 'Approuvé' : 'En attente';
    }

    public function __toString(): string
    {
        return 'Avis #' . $this->id . ' - ' . $this->rating . '/5';
    }
}