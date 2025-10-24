<?php

namespace App\Entity;

use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\Get;
use ApiPlatform\Metadata\GetCollection;
use ApiPlatform\Metadata\Post;
use ApiPlatform\Metadata\Put;
use ApiPlatform\Metadata\Patch;
use ApiPlatform\Metadata\Delete;
use App\Repository\NotificationRepository;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Serializer\Annotation\Groups;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity(repositoryClass: NotificationRepository::class)]
#[ApiResource(
    operations: [
        new GetCollection(
            normalizationContext: ['groups' => ['notification:read:collection']],
            security: "is_granted('ROLE_USER')"
        ),
        new Get(
            normalizationContext: ['groups' => ['notification:read']],
            security: "is_granted('ROLE_USER') and object.getUser() == user"
        ),
        new Post(
            denormalizationContext: ['groups' => ['notification:write']],
            normalizationContext: ['groups' => ['notification:read']],
            security: "is_granted('ROLE_ADMIN') or is_granted('ROLE_SYSTEM')"
        ),
        new Put(
            denormalizationContext: ['groups' => ['notification:update']],
            normalizationContext: ['groups' => ['notification:read']],
            security: "is_granted('ROLE_ADMIN') or (is_granted('ROLE_USER') and object.getUser() == user)"
        ),
        new Patch(
            denormalizationContext: ['groups' => ['notification:update']],
            normalizationContext: ['groups' => ['notification:read']],
            security: "is_granted('ROLE_ADMIN') or (is_granted('ROLE_USER') and object.getUser() == user)"
        ),
        new Delete(
            security: "is_granted('ROLE_ADMIN') or (is_granted('ROLE_USER') and object.getUser() == user)"
        )
    ],
    normalizationContext: ['groups' => ['notification:read']],
    denormalizationContext: ['groups' => ['notification:write']]
)]
class Notification
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    #[Groups(['notification:read', 'notification:read:collection'])]
    private ?int $id = null;

    #[ORM\ManyToOne(targetEntity: User::class, inversedBy: 'notifications')]
    #[ORM\JoinColumn(nullable: false)]
    #[Assert\NotNull]
    #[Groups(['notification:read', 'notification:read:collection'])]
    private User $user;

    #[ORM\Column(length: 255)]
    #[Assert\NotBlank]
    #[Assert\Length(max: 255)]
    #[Groups(['notification:read', 'notification:read:collection', 'notification:write'])]
    private string $title;

    #[ORM\Column(type: 'text')]
    #[Assert\NotBlank]
    #[Groups(['notification:read', 'notification:read:collection', 'notification:write'])]
    private string $message;

    #[ORM\Column(length: 20)]
    #[Assert\Choice(['info', 'success', 'warning', 'error', 'system', 'promotion', 'order', 'message'])]
    #[Groups(['notification:read', 'notification:read:collection', 'notification:write'])]
    private string $type = 'info';

    #[ORM\Column]
    #[Groups(['notification:read', 'notification:read:collection', 'notification:update'])]
    private bool $isRead = false;

    #[ORM\Column(type: 'json', nullable: true)]
    #[Groups(['notification:read', 'notification:write', 'notification:update'])]
    private ?array $action = null;

    #[ORM\Column]
    #[Groups(['notification:read', 'notification:read:collection'])]
    private \DateTimeImmutable $createdAt;

    #[ORM\Column(nullable: true)]
    #[Groups(['notification:read'])]
    private ?\DateTimeImmutable $readAt = null;

    #[ORM\Column(length: 50, nullable: true)]
    #[Assert\Choice(['low', 'normal', 'high', 'urgent'])]
    #[Groups(['notification:read', 'notification:read:collection', 'notification:write'])]
    private ?string $priority = 'normal';

    #[ORM\Column(length: 100, nullable: true)]
    #[Groups(['notification:read', 'notification:read:collection', 'notification:write'])]
    private ?string $category = null;

    #[ORM\Column(type: 'json', nullable: true)]
    #[Groups(['notification:read', 'notification:write'])]
    private ?array $data = null;

    #[ORM\Column(nullable: true)]
    #[Groups(['notification:read', 'notification:read:collection'])]
    private ?\DateTimeImmutable $expiresAt = null;

    #[ORM\Column]
    #[Groups(['notification:read', 'notification:read:collection'])]
    private bool $isArchived = false;

    public function __construct()
    {
        $this->createdAt = new \DateTimeImmutable();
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

    public function getTitle(): string
    {
        return $this->title;
    }

    public function setTitle(string $title): self
    {
        $this->title = $title;
        return $this;
    }

    public function getMessage(): string
    {
        return $this->message;
    }

    public function setMessage(string $message): self
    {
        $this->message = $message;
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

    public function isRead(): bool
    {
        return $this->isRead;
    }

    public function setIsRead(bool $isRead): self
    {
        $this->isRead = $isRead;
        if ($isRead && !$this->readAt) {
            $this->readAt = new \DateTimeImmutable();
        } elseif (!$isRead) {
            $this->readAt = null;
        }
        return $this;
    }

    public function markAsRead(): self
    {
        $this->isRead = true;
        $this->readAt = new \DateTimeImmutable();
        return $this;
    }

    public function markAsUnread(): self
    {
        $this->isRead = false;
        $this->readAt = null;
        return $this;
    }

    public function getAction(): ?array
    {
        return $this->action;
    }

    public function setAction(?array $action): self
    {
        $this->action = $action;
        return $this;
    }

    public function setActionButton(string $url, string $label, ?string $method = 'GET'): self
    {
        $this->action = [
            'url' => $url,
            'label' => $label,
            'method' => $method,
            'type' => 'button'
        ];
        return $this;
    }

    public function getCreatedAt(): \DateTimeImmutable
    {
        return $this->createdAt;
    }

    public function setCreatedAt(\DateTimeImmutable $createdAt): self
    {
        $this->createdAt = $createdAt;
        return $this;
    }

    public function getReadAt(): ?\DateTimeImmutable
    {
        return $this->readAt;
    }

    public function setReadAt(?\DateTimeImmutable $readAt): self
    {
        $this->readAt = $readAt;
        return $this;
    }

    public function getPriority(): ?string
    {
        return $this->priority;
    }

    public function setPriority(?string $priority): self
    {
        $this->priority = $priority;
        return $this;
    }

    public function getCategory(): ?string
    {
        return $this->category;
    }

    public function setCategory(?string $category): self
    {
        $this->category = $category;
        return $this;
    }

    public function getData(): ?array
    {
        return $this->data;
    }

    public function setData(?array $data): self
    {
        $this->data = $data;
        return $this;
    }

    public function getExpiresAt(): ?\DateTimeImmutable
    {
        return $this->expiresAt;
    }

    public function setExpiresAt(?\DateTimeImmutable $expiresAt): self
    {
        $this->expiresAt = $expiresAt;
        return $this;
    }

    public function isArchived(): bool
    {
        return $this->isArchived;
    }

    public function setIsArchived(bool $isArchived): self
    {
        $this->isArchived = $isArchived;
        return $this;
    }

    #[Groups(['notification:read', 'notification:read:collection'])]
    public function isNew(): bool
    {
        return !$this->isRead;
    }

    #[Groups(['notification:read', 'notification:read:collection'])]
    public function getTimeAgo(): string
    {
        $now = new \DateTimeImmutable();
        $diff = $now->diff($this->createdAt);

        if ($diff->y > 0) {
            return $diff->y . ' an' . ($diff->y > 1 ? 's' : '') . ' plus tôt';
        }
        if ($diff->m > 0) {
            return $diff->m . ' mois plus tôt';
        }
        if ($diff->d > 0) {
            return $diff->d . ' jour' . ($diff->d > 1 ? 's' : '') . ' plus tôt';
        }
        if ($diff->h > 0) {
            return $diff->h . ' heure' . ($diff->h > 1 ? 's' : '') . ' plus tôt';
        }
        if ($diff->i > 0) {
            return $diff->i . ' minute' . ($diff->i > 1 ? 's' : '') . ' plus tôt';
        }

        return 'À l\'instant';
    }

    #[Groups(['notification:read', 'notification:read:collection'])]
    public function isExpired(): bool
    {
        return $this->expiresAt && $this->expiresAt < new \DateTimeImmutable();
    }

    #[Groups(['notification:read', 'notification:read:collection'])]
    public function hasAction(): bool
    {
        return !empty($this->action);
    }

    #[Groups(['notification:read', 'notification:read:collection'])]
    public function getIcon(): string
    {
        return match($this->type) {
            'success' => 'check-circle',
            'warning' => 'exclamation-triangle',
            'error' => 'exclamation-circle',
            'system' => 'cog',
            'promotion' => 'gift',
            'order' => 'shopping-cart',
            'message' => 'envelope',
            default => 'info-circle'
        };
    }

    public function archive(): self
    {
        $this->isArchived = true;
        return $this;
    }

    public function unarchive(): self
    {
        $this->isArchived = false;
        return $this;
    }

    public function isAccessible(): bool
    {
        return !$this->isArchived && !$this->isExpired();
    }
}