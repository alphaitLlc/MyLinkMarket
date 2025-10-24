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
use ApiPlatform\Doctrine\Orm\Filter\OrderFilter;
use ApiPlatform\Metadata\ApiFilter;
use App\Repository\SupportMessageRepository;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Serializer\Annotation\Groups;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity(repositoryClass: SupportMessageRepository::class)]
#[ApiResource(
    operations: [
        new GetCollection(
            normalizationContext: ['groups' => ['support_message:read:collection']],
            security: "is_granted('ROLE_ADMIN') or is_granted('ROLE_SUPPORT')",
            order: ['createdAt' => 'DESC']
        ),
        new Get(
            normalizationContext: ['groups' => ['support_message:read']],
            security: "is_granted('ROLE_ADMIN') or is_granted('ROLE_SUPPORT') or (is_granted('ROLE_USER') and object.getSender() == user) or (is_granted('ROLE_USER') and object.getTicket().getUser() == user)"
        ),
        new Post(
            denormalizationContext: ['groups' => ['support_message:write']],
            normalizationContext: ['groups' => ['support_message:read']],
            security: "is_granted('ROLE_USER')",
            validationContext: ['groups' => ['support_message:write']]
        ),
        new Put(
            denormalizationContext: ['groups' => ['support_message:update']],
            normalizationContext: ['groups' => ['support_message:read']],
            security: "is_granted('ROLE_ADMIN') or is_granted('ROLE_SUPPORT')"
        ),
        new Patch(
            denormalizationContext: ['groups' => ['support_message:update']],
            normalizationContext: ['groups' => ['support_message:read']],
            security: "is_granted('ROLE_ADMIN') or is_granted('ROLE_SUPPORT')"
        ),
        new Delete(
            security: "is_granted('ROLE_ADMIN')"
        )
    ],
    normalizationContext: ['groups' => ['support_message:read']],
    denormalizationContext: ['groups' => ['support_message:write']]
)]
#[ApiFilter(SearchFilter::class, properties: [
    'ticket.id' => 'exact',
    'sender.id' => 'exact',
    'sender.email' => 'partial',
    'message' => 'partial',
    'isRead' => 'exact',
])]
#[ApiFilter(DateFilter::class, properties: ['createdAt'])]
#[ApiFilter(OrderFilter::class, properties: ['createdAt', 'isRead'])]
class SupportMessage
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    #[Groups(['support_message:read', 'support_message:read:collection'])]
    private ?int $id = null;

    #[ORM\ManyToOne(targetEntity: SupportTicket::class, inversedBy: 'messages')]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    #[Assert\NotNull(groups: ['support_message:write'])]
    #[Groups(['support_message:read', 'support_message:write'])]
    private ?SupportTicket $ticket = null;

    #[ORM\ManyToOne(targetEntity: User::class)]
    #[ORM\JoinColumn(nullable: false)]
    #[Assert\NotNull(groups: ['support_message:write'])]
    #[Groups(['support_message:read', 'support_message:read:collection', 'support_message:write'])]
    private ?User $sender = null;

    #[ORM\Column(type: 'text')]
    #[Assert\NotBlank(groups: ['support_message:write'])]
    #[Assert\Length(
        min: 10,
        max: 5000,
        minMessage: 'Le message doit contenir au moins {{ limit }} caractères',
        maxMessage: 'Le message ne peut pas dépasser {{ limit }} caractères',
        groups: ['support_message:write']
    )]
    #[Groups(['support_message:read', 'support_message:read:collection', 'support_message:write', 'support_message:update'])]
    private ?string $message = null;

    #[ORM\Column(type: 'json', nullable: true)]
    #[Groups(['support_message:read', 'support_message:write', 'support_message:update'])]
    private ?array $attachments = [];

    #[ORM\Column(type: 'boolean')]
    #[Groups(['support_message:read', 'support_message:read:collection', 'support_message:update'])]
    private bool $isRead = false;

    #[ORM\Column(type: 'datetime_immutable')]
    #[Groups(['support_message:read', 'support_message:read:collection'])]
    private ?\DateTimeImmutable $createdAt = null;

    #[ORM\Column(type: 'datetime_immutable', nullable: true)]
    #[Groups(['support_message:read'])]
    private ?\DateTimeImmutable $readAt = null;

    #[ORM\Column(type: 'boolean')]
    #[Groups(['support_message:read'])]
    private bool $isInternalNote = false;

    #[ORM\Column(length: 20, nullable: true)]
    #[Assert\Choice(choices: ['text', 'html', 'markdown'])]
    #[Groups(['support_message:read', 'support_message:write'])]
    private ?string $messageFormat = 'text';

    public function __construct()
    {
        $this->createdAt = new \DateTimeImmutable();
        $this->attachments = [];
    }

    // Getters and Setters
    // ===================

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getTicket(): ?SupportTicket
    {
        return $this->ticket;
    }

    public function setTicket(?SupportTicket $ticket): self
    {
        $this->ticket = $ticket;
        return $this;
    }

    public function getSender(): ?User
    {
        return $this->sender;
    }

    public function setSender(?User $sender): self
    {
        $this->sender = $sender;
        return $this;
    }

    public function getMessage(): ?string
    {
        return $this->message;
    }

    public function setMessage(string $message): self
    {
        $this->message = $message;
        return $this;
    }

    public function getAttachments(): array
    {
        return $this->attachments ?? [];
    }

    public function setAttachments(?array $attachments): self
    {
        $this->attachments = $attachments ?? [];
        return $this;
    }

    public function addAttachment(string $attachment): self
    {
        if (!in_array($attachment, $this->attachments, true)) {
            $this->attachments[] = $attachment;
        }
        return $this;
    }

    public function removeAttachment(string $attachment): self
    {
        if (($key = array_search($attachment, $this->attachments, true)) !== false) {
            unset($this->attachments[$key]);
            $this->attachments = array_values($this->attachments);
        }
        return $this;
    }

    public function isRead(): bool
    {
        return $this->isRead;
    }

    public function setIsRead(bool $isRead): self
    {
        $this->isRead = $isRead;
        
        if ($isRead && $this->readAt === null) {
            $this->readAt = new \DateTimeImmutable();
        } elseif (!$isRead) {
            $this->readAt = null;
        }
        
        return $this;
    }

    public function getCreatedAt(): ?\DateTimeImmutable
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

    public function isInternalNote(): bool
    {
        return $this->isInternalNote;
    }

    public function setIsInternalNote(bool $isInternalNote): self
    {
        $this->isInternalNote = $isInternalNote;
        return $this;
    }

    public function getMessageFormat(): ?string
    {
        return $this->messageFormat;
    }

    public function setMessageFormat(?string $messageFormat): self
    {
        $this->messageFormat = $messageFormat;
        return $this;
    }

    // Business Logic Methods
    // ======================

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

    public function isFromUser(User $user): bool
    {
        return $this->sender && $this->sender->getId() === $user->getId();
    }

    public function canBeEditedBy(User $user): bool
    {
        return $this->isFromUser($user) && 
               $this->createdAt > new \DateTimeImmutable('-5 minutes');
    }

    public function hasAttachments(): bool
    {
        return !empty($this->attachments);
    }

    public function getAttachmentCount(): int
    {
        return count($this->attachments);
    }

    // API Calculated Properties
    // ========================

    #[Groups(['support_message:read', 'support_message:read:collection'])]
    public function getSenderName(): string
    {
        return $this->sender ? $this->sender->getFullName() : 'Unknown';
    }

    #[Groups(['support_message:read', 'support_message:read:collection'])]
    public function getSenderEmail(): string
    {
        return $this->sender ? $this->sender->getEmail() : 'unknown@example.com';
    }

    #[Groups(['support_message:read', 'support_message:read:collection'])]
    public function getTicketId(): ?int
    {
        return $this->ticket ? $this->ticket->getId() : null;
    }

    #[Groups(['support_message:read', 'support_message:read:collection'])]
    public function getTicketSubject(): ?string
    {
        return $this->ticket ? $this->ticket->getSubject() : null;
    }

    #[Groups(['support_message:read', 'support_message:read:collection'])]
    public function isRecent(): bool
    {
        return $this->createdAt > new \DateTimeImmutable('-5 minutes');
    }

    #[Groups(['support_message:read', 'support_message:read:collection'])]
    public function getTimeAgo(): string
    {
        $now = new \DateTimeImmutable();
        $interval = $now->diff($this->createdAt);

        if ($interval->y > 0) return $interval->y . ' an(s)';
        if ($interval->m > 0) return $interval->m . ' mois';
        if ($interval->d > 0) return $interval->d . ' jour(s)';
        if ($interval->h > 0) return $interval->h . ' heure(s)';
        if ($interval->i > 0) return $interval->i . ' minute(s)';
        
        return 'à l\'instant';
    }

    #[Groups(['support_message:read'])]
    public function getMessageExcerpt(int $length = 100): string
    {
        if (strlen($this->message) <= $length) {
            return $this->message;
        }

        return substr($this->message, 0, $length) . '...';
    }

    #[Groups(['support_message:read', 'support_message:read:collection'])]
    public function getStatus(): string
    {
        if ($this->isInternalNote) {
            return 'internal';
        }

        if ($this->isRead) {
            return 'read';
        }

        return 'unread';
    }

    #[Groups(['support_message:read'])]
    public function getFormattedMessage(): string
    {
        switch ($this->messageFormat) {
            case 'html':
                return $this->message;
            case 'markdown':
                // Convert markdown to HTML (you would need a markdown parser)
                return nl2br(htmlspecialchars($this->message));
            default:
                return nl2br(htmlspecialchars($this->message));
        }
    }

    public function __toString(): string
    {
        return sprintf(
            'Message #%d de %s pour le ticket #%d',
            $this->id,
            $this->sender ? $this->sender->getEmail() : 'Unknown',
            $this->ticket ? $this->ticket->getId() : 0
        );
    }
}