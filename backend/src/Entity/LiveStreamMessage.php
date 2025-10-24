<?php

namespace App\Entity;

use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\Get;
use ApiPlatform\Metadata\GetCollection;
use ApiPlatform\Metadata\Post;
use ApiPlatform\Metadata\Put;
use ApiPlatform\Metadata\Patch;
use ApiPlatform\Metadata\Delete;
use App\Repository\LiveStreamMessageRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Serializer\Annotation\Groups;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity(repositoryClass: LiveStreamMessageRepository::class)]
#[ApiResource(
    operations: [
        new GetCollection(
            normalizationContext: ['groups' => ['livestream_message:read:collection']],
            security: "is_granted('ROLE_USER')"
        ),
        new Get(
            normalizationContext: ['groups' => ['livestream_message:read']],
            security: "is_granted('ROLE_USER')"
        ),
        new Post(
            denormalizationContext: ['groups' => ['livestream_message:write']],
            normalizationContext: ['groups' => ['livestream_message:read']],
            security: "is_granted('ROLE_USER')"
        ),
        new Put(
            denormalizationContext: ['groups' => ['livestream_message:update']],
            normalizationContext: ['groups' => ['livestream_message:read']],
            security: "is_granted('ROLE_ADMIN') or object.getUser() == user"
        ),
        new Patch(
            denormalizationContext: ['groups' => ['livestream_message:update']],
            normalizationContext: ['groups' => ['livestream_message:read']],
            security: "is_granted('ROLE_ADMIN') or object.getUser() == user"
        ),
        new Delete(
            security: "is_granted('ROLE_ADMIN') or object.getUser() == user"
        )
    ],
    normalizationContext: ['groups' => ['livestream_message:read']],
    denormalizationContext: ['groups' => ['livestream_message:write']]
)]
class LiveStreamMessage
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    #[Groups(['livestream_message:read', 'livestream_message:read:collection'])]
    private ?int $id = null;

    #[ORM\ManyToOne(inversedBy: 'messages')]
    #[ORM\JoinColumn(nullable: false)]
    #[Assert\NotNull]
    #[Groups(['livestream_message:read', 'livestream_message:read:collection'])]
    private ?LiveStream $liveStream = null;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: false)]
    #[Assert\NotNull]
    #[Groups(['livestream_message:read', 'livestream_message:read:collection'])]
    private ?User $user = null;

    #[ORM\Column(type: Types::TEXT)]
    #[Assert\NotBlank]
    #[Assert\Length(max: 500)]
    #[Groups(['livestream_message:read', 'livestream_message:read:collection', 'livestream_message:write'])]
    private ?string $content = null;

    #[ORM\Column(length: 20)]
    #[Assert\NotBlank]
    #[Assert\Choice(choices: ['text', 'emoji', 'system', 'product_highlight', 'question', 'moderation'])]
    #[Groups(['livestream_message:read', 'livestream_message:read:collection', 'livestream_message:write', 'livestream_message:update'])]
    private ?string $type = 'text';

    #[ORM\Column(type: Types::JSON, nullable: true)]
    #[Groups(['livestream_message:read', 'livestream_message:read:collection', 'livestream_message:write', 'livestream_message:update'])]
    private ?array $metadata = null;

    #[ORM\Column(type: Types::DATETIME_MUTABLE)]
    #[Groups(['livestream_message:read', 'livestream_message:read:collection'])]
    private ?\DateTimeInterface $createdAt = null;

    #[ORM\Column]
    #[Groups(['livestream_message:read', 'livestream_message:read:collection', 'livestream_message:update'])]
    private ?bool $isVisible = true;

    #[ORM\Column(nullable: true)]
    #[Groups(['livestream_message:read', 'livestream_message:read:collection', 'livestream_message:update'])]
    private ?bool $isPinned = false;

    #[ORM\Column(type: Types::DATETIME_MUTABLE, nullable: true)]
    #[Groups(['livestream_message:read', 'livestream_message:read:collection'])]
    private ?\DateTimeInterface $updatedAt = null;

    #[ORM\Column(nullable: true)]
    #[Groups(['livestream_message:read', 'livestream_message:read:collection'])]
    private ?int $likeCount = 0;

    #[ORM\Column(nullable: true)]
    #[Groups(['livestream_message:read', 'livestream_message:read:collection'])]
    private ?int $replyCount = 0;

    #[ORM\ManyToOne(targetEntity: self::class)]
    #[ORM\JoinColumn(nullable: true)]
    #[Groups(['livestream_message:read', 'livestream_message:read:collection'])]
    private ?self $parentMessage = null;

    #[ORM\Column(length: 50, nullable: true)]
    #[Assert\Choice(choices: ['pending', 'approved', 'rejected', 'flagged'])]
    #[Groups(['livestream_message:read', 'livestream_message:update'])]
    private ?string $moderationStatus = 'pending';

    #[ORM\Column(type: Types::TEXT, nullable: true)]
    #[Groups(['livestream_message:read', 'livestream_message:update'])]
    private ?string $moderationReason = null;

    public function __construct()
    {
        $this->createdAt = new \DateTime();
        $this->updatedAt = new \DateTime();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getLiveStream(): ?LiveStream
    {
        return $this->liveStream;
    }

    public function setLiveStream(?LiveStream $liveStream): static
    {
        $this->liveStream = $liveStream;
        return $this;
    }

    public function getUser(): ?User
    {
        return $this->user;
    }

    public function setUser(?User $user): static
    {
        $this->user = $user;
        return $this;
    }

    public function getContent(): ?string
    {
        return $this->content;
    }

    public function setContent(string $content): static
    {
        $this->content = $content;
        $this->updatedAt = new \DateTime();
        return $this;
    }

    public function getType(): ?string
    {
        return $this->type;
    }

    public function setType(string $type): static
    {
        $this->type = $type;
        $this->updatedAt = new \DateTime();
        return $this;
    }

    public function getMetadata(): ?array
    {
        return $this->metadata;
    }

    public function setMetadata(?array $metadata): static
    {
        $this->metadata = $metadata;
        $this->updatedAt = new \DateTime();
        return $this;
    }

    public function getCreatedAt(): ?\DateTimeInterface
    {
        return $this->createdAt;
    }

    public function setCreatedAt(\DateTimeInterface $createdAt): static
    {
        $this->createdAt = $createdAt;
        return $this;
    }

    public function isVisible(): ?bool
    {
        return $this->isVisible;
    }

    public function setIsVisible(bool $isVisible): static
    {
        $this->isVisible = $isVisible;
        $this->updatedAt = new \DateTime();
        return $this;
    }

    public function isPinned(): ?bool
    {
        return $this->isPinned;
    }

    public function setIsPinned(?bool $isPinned): static
    {
        $this->isPinned = $isPinned;
        $this->updatedAt = new \DateTime();
        return $this;
    }

    public function getUpdatedAt(): ?\DateTimeInterface
    {
        return $this->updatedAt;
    }

    public function setUpdatedAt(?\DateTimeInterface $updatedAt): static
    {
        $this->updatedAt = $updatedAt;
        return $this;
    }

    public function getLikeCount(): ?int
    {
        return $this->likeCount;
    }

    public function setLikeCount(?int $likeCount): static
    {
        $this->likeCount = $likeCount;
        return $this;
    }

    public function incrementLikeCount(): static
    {
        $this->likeCount++;
        return $this;
    }

    public function decrementLikeCount(): static
    {
        $this->likeCount = max(0, $this->likeCount - 1);
        return $this;
    }

    public function getReplyCount(): ?int
    {
        return $this->replyCount;
    }

    public function setReplyCount(?int $replyCount): static
    {
        $this->replyCount = $replyCount;
        return $this;
    }

    public function incrementReplyCount(): static
    {
        $this->replyCount++;
        return $this;
    }

    public function getParentMessage(): ?self
    {
        return $this->parentMessage;
    }

    public function setParentMessage(?self $parentMessage): static
    {
        $this->parentMessage = $parentMessage;
        return $this;
    }

    public function getModerationStatus(): ?string
    {
        return $this->moderationStatus;
    }

    public function setModerationStatus(?string $moderationStatus): static
    {
        $this->moderationStatus = $moderationStatus;
        $this->updatedAt = new \DateTime();
        return $this;
    }

    public function getModerationReason(): ?string
    {
        return $this->moderationReason;
    }

    public function setModerationReason(?string $moderationReason): static
    {
        $this->moderationReason = $moderationReason;
        $this->updatedAt = new \DateTime();
        return $this;
    }

    #[Groups(['livestream_message:read', 'livestream_message:read:collection'])]
    public function isFromStreamer(): bool
    {
        return $this->liveStream && $this->user && $this->liveStream->getStreamer() === $this->user;
    }

    #[Groups(['livestream_message:read', 'livestream_message:read:collection'])]
    public function isModerated(): bool
    {
        return $this->moderationStatus !== 'pending';
    }

    #[Groups(['livestream_message:read', 'livestream_message:read:collection'])]
    public function isApproved(): bool
    {
        return $this->moderationStatus === 'approved';
    }

    #[Groups(['livestream_message:read', 'livestream_message:read:collection'])]
    public function isRejected(): bool
    {
        return $this->moderationStatus === 'rejected';
    }

    #[Groups(['livestream_message:read', 'livestream_message:read:collection'])]
    public function isFlagged(): bool
    {
        return $this->moderationStatus === 'flagged';
    }

    #[Groups(['livestream_message:read', 'livestream_message:read:collection'])]
    public function getFormattedCreatedAt(): string
    {
        return $this->createdAt->format('H:i:s');
    }

    #[Groups(['livestream_message:read', 'livestream_message:read:collection'])]
    public function getTimeSinceCreation(): string
    {
        $now = new \DateTime();
        $interval = $now->diff($this->createdAt);

        if ($interval->d > 0) {
            return $interval->d . 'j';
        } elseif ($interval->h > 0) {
            return $interval->h . 'h';
        } elseif ($interval->i > 0) {
            return $interval->i . 'min';
        } else {
            return $interval->s . 's';
        }
    }
}