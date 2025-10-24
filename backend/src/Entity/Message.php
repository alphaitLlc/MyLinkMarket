<?php

namespace App\Entity;

use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\Get;
use ApiPlatform\Metadata\GetCollection;
use ApiPlatform\Metadata\Post;
use ApiPlatform\Metadata\Put;
use ApiPlatform\Metadata\Patch;
use ApiPlatform\Metadata\Delete;
use App\Repository\MessageRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Serializer\Annotation\Groups;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity(repositoryClass: MessageRepository::class)]
#[ORM\Table(name: 'messages')]
#[ApiResource(
    operations: [
        new GetCollection(
            normalizationContext: ['groups' => ['message:read:collection']],
            security: "is_granted('ROLE_USER')"
        ),
        new Get(
            normalizationContext: ['groups' => ['message:read']],
            security: "is_granted('ROLE_USER') and (object.getSender() == user or object.getReceiver() == user)"
        ),
        new Post(
            denormalizationContext: ['groups' => ['message:write']],
            normalizationContext: ['groups' => ['message:read']],
            security: "is_granted('ROLE_USER')"
        ),
        new Put(
            denormalizationContext: ['groups' => ['message:update']],
            normalizationContext: ['groups' => ['message:read']],
            security: "is_granted('ROLE_USER') and object.getSender() == user"
        ),
        new Patch(
            denormalizationContext: ['groups' => ['message:update']],
            normalizationContext: ['groups' => ['message:read']],
            security: "is_granted('ROLE_USER') and object.getSender() == user"
        ),
        new Delete(
            security: "is_granted('ROLE_USER') and (object.getSender() == user or object.getReceiver() == user)"
        )
    ],
    normalizationContext: ['groups' => ['message:read']],
    denormalizationContext: ['groups' => ['message:write']]
)]
class Message
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    #[Groups(['message:read', 'message:read:collection'])]
    private ?int $id = null;

    #[ORM\ManyToOne(inversedBy: 'sentMessages')]
    #[ORM\JoinColumn(nullable: false)]
    #[Assert\NotNull(message: 'L\'expéditeur est obligatoire.')]
    #[Groups(['message:read', 'message:read:collection'])]
    private ?User $sender = null;

    #[ORM\ManyToOne(inversedBy: 'receivedMessages')]
    #[ORM\JoinColumn(nullable: false)]
    #[Assert\NotNull(message: 'Le destinataire est obligatoire.')]
    #[Groups(['message:read', 'message:read:collection'])]
    private ?User $receiver = null;

    #[ORM\Column(type: Types::TEXT)]
    #[Assert\NotBlank(message: 'Le contenu du message est obligatoire.')]
    #[Assert\Length(max: 5000, maxMessage: 'Le message ne peut pas dépasser 5000 caractères.')]
    #[Groups(['message:read', 'message:read:collection', 'message:write', 'message:update'])]
    private ?string $content = null;

    #[ORM\Column(type: Types::DATETIME_MUTABLE)]
    #[Groups(['message:read', 'message:read:collection'])]
    private ?\DateTimeInterface $timestamp = null;

    #[ORM\Column(type: Types::BOOLEAN, options: ['default' => false])]
    #[Groups(['message:read', 'message:read:collection'])]
    private bool $isRead = false;

    #[ORM\Column(type: Types::DATETIME_MUTABLE, nullable: true)]
    #[Groups(['message:read'])]
    private ?\DateTimeInterface $readAt = null;

    #[ORM\Column(length: 50, nullable: true)]
    #[Assert\Choice(choices: ['text', 'image', 'file', 'system', 'order', 'product'])]
    #[Groups(['message:read', 'message:read:collection', 'message:write', 'message:update'])]
    private ?string $messageType = 'text';

    #[ORM\Column(type: Types::JSON, nullable: true)]
    #[Groups(['message:read', 'message:write', 'message:update'])]
    private ?array $attachments = null;

    #[ORM\Column(length: 255, nullable: true)]
    #[Groups(['message:read', 'message:write', 'message:update'])]
    private ?string $subject = null;

    #[ORM\Column(type: Types::BOOLEAN, options: ['default' => false])]
    #[Groups(['message:read'])]
    private bool $isDeletedForSender = false;

    #[ORM\Column(type: Types::BOOLEAN, options: ['default' => false])]
    #[Groups(['message:read'])]
    private bool $isDeletedForReceiver = false;

    #[ORM\ManyToOne(targetEntity: self::class)]
    #[ORM\JoinColumn(nullable: true)]
    #[Groups(['message:read'])]
    private ?self $parentMessage = null;

    #[ORM\Column(type: Types::BOOLEAN, options: ['default' => false])]
    #[Groups(['message:read'])]
    private bool $isEdited = false;

    #[ORM\Column(type: Types::DATETIME_MUTABLE, nullable: true)]
    #[Groups(['message:read'])]
    private ?\DateTimeInterface $editedAt = null;

    #[ORM\Column(type: Types::JSON, nullable: true)]
    #[Groups(['message:read'])]
    private ?array $editHistory = null;

    public function __construct()
    {
        $this->timestamp = new \DateTime();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getSender(): ?User
    {
        return $this->sender;
    }

    public function setSender(?User $sender): static
    {
        $this->sender = $sender;
        return $this;
    }

    public function getReceiver(): ?User
    {
        return $this->receiver;
    }

    public function setReceiver(?User $receiver): static
    {
        $this->receiver = $receiver;
        return $this;
    }

    public function getContent(): ?string
    {
        return $this->content;
    }

    public function setContent(string $content): static
    {
        $this->content = $content;
        return $this;
    }

    public function getTimestamp(): ?\DateTimeInterface
    {
        return $this->timestamp;
    }

    public function setTimestamp(\DateTimeInterface $timestamp): static
    {
        $this->timestamp = $timestamp;
        return $this;
    }

    public function isRead(): bool
    {
        return $this->isRead;
    }

    public function setIsRead(bool $isRead): static
    {
        $this->isRead = $isRead;
        if ($isRead && !$this->readAt) {
            $this->readAt = new \DateTime();
        }
        return $this;
    }

    public function getReadAt(): ?\DateTimeInterface
    {
        return $this->readAt;
    }

    public function setReadAt(?\DateTimeInterface $readAt): static
    {
        $this->readAt = $readAt;
        return $this;
    }

    public function getMessageType(): ?string
    {
        return $this->messageType;
    }

    public function setMessageType(?string $messageType): static
    {
        $this->messageType = $messageType;
        return $this;
    }

    public function getAttachments(): ?array
    {
        return $this->attachments;
    }

    public function setAttachments(?array $attachments): static
    {
        $this->attachments = $attachments;
        return $this;
    }

    public function getSubject(): ?string
    {
        return $this->subject;
    }

    public function setSubject(?string $subject): static
    {
        $this->subject = $subject;
        return $this;
    }

    public function isDeletedForSender(): bool
    {
        return $this->isDeletedForSender;
    }

    public function setIsDeletedForSender(bool $isDeletedForSender): static
    {
        $this->isDeletedForSender = $isDeletedForSender;
        return $this;
    }

    public function isDeletedForReceiver(): bool
    {
        return $this->isDeletedForReceiver;
    }

    public function setIsDeletedForReceiver(bool $isDeletedForReceiver): static
    {
        $this->isDeletedForReceiver = $isDeletedForReceiver;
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

    public function isEdited(): bool
    {
        return $this->isEdited;
    }

    public function setIsEdited(bool $isEdited): static
    {
        $this->isEdited = $isEdited;
        if ($isEdited) {
            $this->editedAt = new \DateTime();
            // Ajouter à l'historique des modifications
            $this->editHistory[] = [
                'content' => $this->content,
                'editedAt' => $this->editedAt->format('Y-m-d H:i:s')
            ];
        }
        return $this;
    }

    public function getEditedAt(): ?\DateTimeInterface
    {
        return $this->editedAt;
    }

    public function setEditedAt(?\DateTimeInterface $editedAt): static
    {
        $this->editedAt = $editedAt;
        return $this;
    }

    public function getEditHistory(): ?array
    {
        return $this->editHistory;
    }

    public function setEditHistory(?array $editHistory): static
    {
        $this->editHistory = $editHistory;
        return $this;
    }

    public function markAsRead(): static
    {
        $this->isRead = true;
        $this->readAt = new \DateTime();
        return $this;
    }

    #[Groups(['message:read', 'message:read:collection'])]
    public function getFormattedTimestamp(): string
    {
        if (!$this->timestamp) {
            return '';
        }

        $now = new \DateTime();
        $diff = $now->diff($this->timestamp);

        if ($diff->days === 0) {
            return $this->timestamp->format('H:i');
        } elseif ($diff->days === 1) {
            return 'Hier ' . $this->timestamp->format('H:i');
        } elseif ($diff->days < 7) {
            return $this->timestamp->format('D H:i');
        } else {
            return $this->timestamp->format('d/m/Y H:i');
        }
    }

    #[Groups(['message:read:collection'])]
    public function getPreview(int $length = 100): string
    {
        if (!$this->content) {
            return '';
        }

        if (strlen($this->content) <= $length) {
            return $this->content;
        }

        return substr($this->content, 0, $length) . '...';
    }

    #[Groups(['message:read'])]
    public function isFromCurrentUser(): bool
    {
        // Cette méthode sera évaluée dans le contexte de l'utilisateur connecté
        return $this->sender !== null; // La logique exacte dépendra du contexte
    }

    #[Groups(['message:read'])]
    public function isEditable(): bool
    {
        // Un message peut être édité pendant 5 minutes après l'envoi
        if (!$this->timestamp) {
            return false;
        }
        
        $now = new \DateTimeImmutable();
        $interval = $now->getTimestamp() - $this->timestamp->getTimestamp();
        
        return $interval <= 300; // 5 minutes en secondes
    }
    
    // Alias for backward compatibility
    public function canEdit(): bool
    {
        return $this->isEditable();
    }

    #[Groups(['message:read'])]
    public function getAttachmentCount(): int
    {
        return $this->attachments ? count($this->attachments) : 0;
    }

    public function softDeleteForUser(User $user): static
    {
        if ($this->sender === $user) {
            $this->isDeletedForSender = true;
        } elseif ($this->receiver === $user) {
            $this->isDeletedForReceiver = true;
        }

        return $this;
    }

    public function isVisibleForUser(User $user): bool
    {
        if ($this->sender === $user) {
            return !$this->isDeletedForSender;
        } elseif ($this->receiver === $user) {
            return !$this->isDeletedForReceiver;
        }

        return false;
    }
}