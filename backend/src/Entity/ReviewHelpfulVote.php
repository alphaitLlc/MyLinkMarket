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
use ApiPlatform\Doctrine\Orm\Filter\DateFilter;
use ApiPlatform\Doctrine\Orm\Filter\BooleanFilter;
use ApiPlatform\Metadata\ApiFilter;
use App\Repository\ReviewHelpfulVoteRepository;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Serializer\Annotation\Groups;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity(repositoryClass: ReviewHelpfulVoteRepository::class)]
#[ApiResource(
    operations: [
        new GetCollection(
            normalizationContext: ['groups' => ['review_vote:read:collection']],
            security: "is_granted('ROLE_ADMIN') or (is_granted('ROLE_USER') and object.getUser() == user)"
        ),
        new Get(
            normalizationContext: ['groups' => ['review_vote:read']],
            security: "is_granted('ROLE_ADMIN') or (is_granted('ROLE_USER') and object.getUser() == user)"
        ),
        new Post(
            denormalizationContext: ['groups' => ['review_vote:write']],
            normalizationContext: ['groups' => ['review_vote:read']],
            security: "is_granted('ROLE_USER')",
            validationContext: ['groups' => ['review_vote:write']]
        ),
        new Put(
            denormalizationContext: ['groups' => ['review_vote:update']],
            normalizationContext: ['groups' => ['review_vote:read']],
            security: "is_granted('ROLE_ADMIN') or (is_granted('ROLE_USER') and object.getUser() == user)"
        ),
        new Patch(
            denormalizationContext: ['groups' => ['review_vote:update']],
            normalizationContext: ['groups' => ['review_vote:read']],
            security: "is_granted('ROLE_ADMIN') or (is_granted('ROLE_USER') and object.getUser() == user)"
        ),
        new Delete(
            security: "is_granted('ROLE_ADMIN') or (is_granted('ROLE_USER') and object.getUser() == user)"
        )
    ],
    normalizationContext: ['groups' => ['review_vote:read']],
    denormalizationContext: ['groups' => ['review_vote:write']]
)]
#[ApiFilter(SearchFilter::class, properties: [
    'review.id' => 'exact',
    'user.id' => 'exact',
    'user.email' => 'partial'
])]
#[ApiFilter(BooleanFilter::class, properties: ['isHelpful'])]
#[ApiFilter(DateFilter::class, properties: ['votedAt'])]
class ReviewHelpfulVote
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    #[Groups(['review_vote:read', 'review_vote:read:collection'])]
    private ?int $id = null;

    #[ORM\ManyToOne(targetEntity: Review::class, inversedBy: 'helpfulVotes')]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    #[Assert\NotNull(groups: ['review_vote:write'])]
    #[Groups(['review_vote:read', 'review_vote:write'])]
    private Review $review;

    #[ORM\ManyToOne(targetEntity: User::class)]
    #[ORM\JoinColumn(nullable: false)]
    #[Assert\NotNull(groups: ['review_vote:write'])]
    #[Groups(['review_vote:read', 'review_vote:write'])]
    private User $user;

    #[ORM\Column(type: 'boolean')]
    #[Assert\NotNull(groups: ['review_vote:write', 'review_vote:update'])]
    #[Groups(['review_vote:read', 'review_vote:read:collection', 'review_vote:write', 'review_vote:update'])]
    private bool $isHelpful = true;

    #[ORM\Column(type: 'datetime_immutable')]
    #[Groups(['review_vote:read'])]
    private \DateTimeImmutable $votedAt;

    public function __construct()
    {
        $this->votedAt = new \DateTimeImmutable();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getReview(): Review
    {
        return $this->review;
    }

    public function setReview(Review $review): self
    {
        $this->review = $review;
        return $this;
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

    public function isHelpful(): bool
    {
        return $this->isHelpful;
    }

    public function setIsHelpful(bool $isHelpful): self
    {
        $this->isHelpful = $isHelpful;
        return $this;
    }

    public function getVotedAt(): \DateTimeImmutable
    {
        return $this->votedAt;
    }

    #[Groups(['review_vote:read', 'review_vote:read:collection'])]
    public function getVoteType(): string
    {
        return $this->isHelpful ? 'helpful' : 'not_helpful';
    }

    #[Groups(['review_vote:read', 'review_vote:read:collection'])]
    public function getReviewId(): int
    {
        return $this->review->getId();
    }

    #[Groups(['review_vote:read', 'review_vote:read:collection'])]
    public function getUserId(): int
    {
        return $this->user->getId();
    }

    #[Groups(['review_vote:read', 'review_vote:read:collection'])]
    public function getUserEmail(): string
    {
        return $this->user->getEmail();
    }

    #[Groups(['review_vote:read', 'review_vote:read:collection'])]
    public function getReviewTitle(): string
    {
        return $this->review->getTitle() ?? 'Sans titre';
    }

    #[Groups(['review_vote:read', 'review_vote:read:collection'])]
    public function getProductId(): int
    {
        return $this->review->getProduct()->getId();
    }

    #[Groups(['review_vote:read', 'review_vote:read:collection'])]
    public function getProductName(): string
    {
        return $this->review->getProduct()->getName();
    }

    #[Groups(['review_vote:read', 'review_vote:read:collection'])]
    public function isRecent(): bool
    {
        return $this->votedAt > new \DateTimeImmutable('-7 days');
    }

    #[Groups(['review_vote:read', 'review_vote:read:collection'])]
    public function getTimeAgo(): string
    {
        $now = new \DateTimeImmutable();
        $interval = $now->diff($this->votedAt);

        if ($interval->y > 0) return $interval->y . ' an(s)';
        if ($interval->m > 0) return $interval->m . ' mois';
        if ($interval->d > 0) return $interval->d . ' jour(s)';
        if ($interval->h > 0) return $interval->h . ' heure(s)';
        if ($interval->i > 0) return $interval->i . ' minute(s)';
        
        return 'quelques secondes';
    }

    public function __toString(): string
    {
        return sprintf(
            'Vote %s de %s pour la review #%d',
            $this->isHelpful ? 'utile' : 'non utile',
            $this->user->getEmail(),
            $this->review->getId()
        );
    }
}