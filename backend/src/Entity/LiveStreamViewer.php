<?php

namespace App\Entity;

use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\Get;
use ApiPlatform\Metadata\GetCollection;
use ApiPlatform\Metadata\Post;
use ApiPlatform\Metadata\Put;
use ApiPlatform\Metadata\Patch;
use ApiPlatform\Metadata\Delete;
use App\Repository\LiveStreamViewerRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Serializer\Annotation\Groups;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity(repositoryClass: LiveStreamViewerRepository::class)]
#[ApiResource(
    operations: [
        new GetCollection(
            normalizationContext: ['groups' => ['livestream_viewer:read:collection']],
            security: "is_granted('ROLE_ADMIN') or (is_granted('ROLE_USER') and object.getLiveStream().getStreamer() == user)"
        ),
        new Get(
            normalizationContext: ['groups' => ['livestream_viewer:read']],
            security: "is_granted('ROLE_ADMIN') or object.getUser() == user or object.getLiveStream().getStreamer() == user"
        ),
        new Post(
            denormalizationContext: ['groups' => ['livestream_viewer:write']],
            normalizationContext: ['groups' => ['livestream_viewer:read']],
            security: "is_granted('ROLE_USER')"
        ),
        new Put(
            denormalizationContext: ['groups' => ['livestream_viewer:update']],
            normalizationContext: ['groups' => ['livestream_viewer:read']],
            security: "is_granted('ROLE_ADMIN') or object.getUser() == user"
        ),
        new Patch(
            denormalizationContext: ['groups' => ['livestream_viewer:update']],
            normalizationContext: ['groups' => ['livestream_viewer:read']],
            security: "is_granted('ROLE_ADMIN') or object.getUser() == user"
        ),
        new Delete(
            security: "is_granted('ROLE_ADMIN')"
        )
    ],
    normalizationContext: ['groups' => ['livestream_viewer:read']],
    denormalizationContext: ['groups' => ['livestream_viewer:write']]
)]
class LiveStreamViewer
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    #[Groups(['livestream_viewer:read', 'livestream_viewer:read:collection'])]
    private ?int $id = null;

    #[ORM\ManyToOne(inversedBy: 'viewers')]
    #[ORM\JoinColumn(nullable: false)]
    #[Assert\NotNull]
    #[Groups(['livestream_viewer:read', 'livestream_viewer:read:collection', 'livestream_viewer:write'])]
    private ?LiveStream $liveStream = null;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: true)]
    #[Groups(['livestream_viewer:read', 'livestream_viewer:read:collection', 'livestream_viewer:write'])]
    private ?User $user = null;

    #[ORM\Column(length: 255, nullable: true)]
    #[Groups(['livestream_viewer:read', 'livestream_viewer:read:collection'])]
    private ?string $sessionId = null;

    #[ORM\Column(length: 100, nullable: true)]
    #[Groups(['livestream_viewer:read', 'livestream_viewer:read:collection'])]
    private ?string $ipAddress = null;

    #[ORM\Column(length: 255, nullable: true)]
    #[Groups(['livestream_viewer:read', 'livestream_viewer:read:collection'])]
    private ?string $userAgent = null;

    #[ORM\Column(type: Types::DATETIME_MUTABLE)]
    #[Groups(['livestream_viewer:read', 'livestream_viewer:read:collection'])]
    private ?\DateTimeInterface $joinedAt = null;

    #[ORM\Column(type: Types::DATETIME_MUTABLE, nullable: true)]
    #[Groups(['livestream_viewer:read', 'livestream_viewer:read:collection'])]
    private ?\DateTimeInterface $leftAt = null;

    #[ORM\Column(nullable: true)]
    #[Groups(['livestream_viewer:read', 'livestream_viewer:read:collection'])]
    private ?int $watchDuration = 0;

    #[ORM\Column]
    #[Groups(['livestream_viewer:read', 'livestream_viewer:read:collection'])]
    private ?bool $isActive = true;

    #[ORM\Column(nullable: true)]
    #[Groups(['livestream_viewer:read', 'livestream_viewer:read:collection'])]
    private ?int $messageCount = 0;

    #[ORM\Column(nullable: true)]
    #[Groups(['livestream_viewer:read', 'livestream_viewer:read:collection'])]
    private ?int $likeCount = 0;

    #[ORM\Column(type: Types::JSON, nullable: true)]
    #[Groups(['livestream_viewer:read'])]
    private ?array $metadata = null;

    #[ORM\Column(length: 50, nullable: true)]
    #[Assert\Choice(choices: ['anonymous', 'registered', 'moderator', 'streamer'])]
    #[Groups(['livestream_viewer:read', 'livestream_viewer:read:collection'])]
    private ?string $viewerType = 'anonymous';

    public function __construct()
    {
        $this->joinedAt = new \DateTime();
        $this->sessionId = uniqid('viewer_', true);
        $this->watchDuration = 0;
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
        
        // Déterminer le type de viewer
        if ($user) {
            $this->viewerType = 'registered';
            if ($this->liveStream && $this->liveStream->getStreamer() === $user) {
                $this->viewerType = 'streamer';
            }
        }
        
        return $this;
    }

    public function getSessionId(): ?string
    {
        return $this->sessionId;
    }

    public function setSessionId(?string $sessionId): static
    {
        $this->sessionId = $sessionId;
        return $this;
    }

    public function getIpAddress(): ?string
    {
        return $this->ipAddress;
    }

    public function setIpAddress(?string $ipAddress): static
    {
        $this->ipAddress = $ipAddress;
        return $this;
    }

    public function getUserAgent(): ?string
    {
        return $this->userAgent;
    }

    public function setUserAgent(?string $userAgent): static
    {
        $this->userAgent = $userAgent;
        return $this;
    }

    public function getJoinedAt(): ?\DateTimeInterface
    {
        return $this->joinedAt;
    }

    public function setJoinedAt(\DateTimeInterface $joinedAt): static
    {
        $this->joinedAt = $joinedAt;
        return $this;
    }

    public function getLeftAt(): ?\DateTimeInterface
    {
        return $this->leftAt;
    }

    public function setLeftAt(?\DateTimeInterface $leftAt): static
    {
        $this->leftAt = $leftAt;
        
        if ($leftAt && $this->joinedAt) {
            $this->watchDuration = $leftAt->getTimestamp() - $this->joinedAt->getTimestamp();
            $this->isActive = false;
        }
        
        return $this;
    }

    public function getWatchDuration(): ?int
    {
        // Si le viewer est toujours actif, calculer la durée en temps réel
        if ($this->isActive && $this->joinedAt) {
            return (new \DateTime())->getTimestamp() - $this->joinedAt->getTimestamp();
        }
        
        return $this->watchDuration;
    }

    public function setWatchDuration(?int $watchDuration): static
    {
        $this->watchDuration = $watchDuration;
        return $this;
    }

    public function isActive(): ?bool
    {
        return $this->isActive;
    }

    public function setIsActive(bool $isActive): static
    {
        $this->isActive = $isActive;
        
        if (!$isActive && !$this->leftAt) {
            $this->leftAt = new \DateTime();
            $this->watchDuration = $this->leftAt->getTimestamp() - $this->joinedAt->getTimestamp();
        }
        
        return $this;
    }

    public function getMessageCount(): ?int
    {
        return $this->messageCount;
    }

    public function setMessageCount(?int $messageCount): static
    {
        $this->messageCount = $messageCount;
        return $this;
    }

    public function incrementMessageCount(): static
    {
        $this->messageCount++;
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

    public function getMetadata(): ?array
    {
        return $this->metadata;
    }

    public function setMetadata(?array $metadata): static
    {
        $this->metadata = $metadata;
        return $this;
    }

    public function getViewerType(): ?string
    {
        return $this->viewerType;
    }

    public function setViewerType(?string $viewerType): static
    {
        $this->viewerType = $viewerType;
        return $this;
    }

    #[Groups(['livestream_viewer:read', 'livestream_viewer:read:collection'])]
    public function getFormattedWatchDuration(): ?string
    {
        $duration = $this->getWatchDuration();
        if (!$duration) {
            return null;
        }

        $hours = floor($duration / 3600);
        $minutes = floor(($duration % 3600) / 60);
        $seconds = $duration % 60;

        if ($hours > 0) {
            return sprintf('%dh %02dm %02ds', $hours, $minutes, $seconds);
        }

        return sprintf('%02dm %02ds', $minutes, $seconds);
    }

    #[Groups(['livestream_viewer:read', 'livestream_viewer:read:collection'])]
    public function isRegisteredUser(): bool
    {
        return $this->user !== null;
    }

    #[Groups(['livestream_viewer:read', 'livestream_viewer:read:collection'])]
    public function isStreamer(): bool
    {
        return $this->viewerType === 'streamer';
    }

    #[Groups(['livestream_viewer:read', 'livestream_viewer:read:collection'])]
    public function isModerator(): bool
    {
        return $this->viewerType === 'moderator';
    }

    #[Groups(['livestream_viewer:read', 'livestream_viewer:read:collection'])]
    public function getTimeSinceJoin(): string
    {
        $now = new \DateTime();
        $interval = $now->diff($this->joinedAt);

        if ($interval->d > 0) {
            return $interval->d . 'j ' . $interval->h . 'h';
        } elseif ($interval->h > 0) {
            return $interval->h . 'h ' . $interval->i . 'min';
        } elseif ($interval->i > 0) {
            return $interval->i . 'min ' . $interval->s . 's';
        } else {
            return $interval->s . 's';
        }
    }

    public function leaveStream(): static
    {
        $this->setIsActive(false);
        return $this;
    }
}