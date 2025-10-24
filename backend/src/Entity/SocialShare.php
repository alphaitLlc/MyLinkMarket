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
use ApiPlatform\Doctrine\Orm\Filter\RangeFilter;
use ApiPlatform\Metadata\ApiFilter;
use App\Repository\SocialShareRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Serializer\Annotation\Groups;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity(repositoryClass: SocialShareRepository::class)]
#[ApiResource(
    operations: [
        new GetCollection(
            normalizationContext: ['groups' => ['social_share:read:collection']],
            security: "is_granted('ROLE_ADMIN')", // Seul l'admin voit tous les partages
        ),
        new Get(
            normalizationContext: ['groups' => ['social_share:read']],
            security: "is_granted('ROLE_ADMIN') or (is_granted('ROLE_USER') and object.getUser() == user)"
        ),
        new Post(
            denormalizationContext: ['groups' => ['social_share:write']],
            normalizationContext: ['groups' => ['social_share:read']],
            security: "is_granted('ROLE_USER')", // Un user connecté peut créer un partage
            validationContext: ['groups' => ['social_share:write']]
        ),
        new Put(
            denormalizationContext: ['groups' => ['social_share:update']],
            normalizationContext: ['groups' => ['social_share:read']],
            security: "is_granted('ROLE_ADMIN')", // Seul l'admin peut remplacer entièrement un partage
        ),
        new Patch(
            denormalizationContext: ['groups' => ['social_share:update']],
            normalizationContext: ['groups' => ['social_share:read']],
            security: "is_granted('ROLE_ADMIN')", // Seul l'admin peut modifier partiellement un partage
        ),
        new Delete(
            security: "is_granted('ROLE_ADMIN')" // Seul l'admin peut supprimer
        )
    ],
    normalizationContext: ['groups' => ['social_share:read']],
    denormalizationContext: ['groups' => ['social_share:write']]
)]
#[ApiFilter(SearchFilter::class, properties: [
    'user.id' => 'exact',
    'user.email' => 'partial',
    'platform' => 'exact',
    'entityType' => 'exact',
    'entityId' => 'exact',
    'country' => 'partial',
])]
#[ApiFilter(DateFilter::class, properties: ['createdAt', 'lastClickAt'])]
#[ApiFilter(RangeFilter::class, properties: ['clickCount'])]
class SocialShare
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    #[Groups(['social_share:read', 'social_share:read:collection'])]
    private ?int $id = null;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: false)]
    #[Assert\NotNull(groups: ['social_share:write'])]
    #[Groups(['social_share:read', 'social_share:read:collection', 'social_share:write'])]
    private ?User $user = null;

    #[ORM\Column(length: 50)]
    #[Assert\NotBlank(groups: ['social_share:write'])]
    #[Assert\Choice(choices: ['facebook', 'twitter', 'instagram', 'tiktok', 'whatsapp', 'telegram', 'email', 'sms', 'linkedin', 'pinterest', 'copy'], groups: ['social_share:write'])]
    #[Groups(['social_share:read', 'social_share:read:collection', 'social_share:write', 'social_share:update'])]
    private ?string $platform = null;

    #[ORM\Column(length: 50)]
    #[Assert\NotBlank(groups: ['social_share:write'])]
    #[Assert\Choice(choices: ['product', 'livestream', 'user', 'order', 'post'], groups: ['social_share:write'])]
    #[Groups(['social_share:read', 'social_share:read:collection', 'social_share:write', 'social_share:update'])]
    private ?string $entityType = null;

    #[ORM\Column(length: 255)]
    #[Assert\NotBlank(groups: ['social_share:write'])]
    #[Groups(['social_share:read', 'social_share:read:collection', 'social_share:write', 'social_share:update'])]
    private ?string $entityId = null;

    #[ORM\Column(length: 255, nullable: true)]
    #[Groups(['social_share:read'])] // Généré côté serveur, pas en écriture
    private ?string $url = null;

    #[ORM\Column(type: Types::JSON, nullable: true)]
    #[Groups(['social_share:read'])] // Généré côté serveur, pas en écriture
    private ?array $utmParams = null;

    #[ORM\Column(type: Types::DATETIME_MUTABLE)]
    #[Groups(['social_share:read', 'social_share:read:collection'])]
    private ?\DateTimeInterface $createdAt = null;

    #[ORM\Column(length: 45, nullable: true)]
    #[Groups(['social_share:read'])] // Rempli côté serveur, pas en écriture
    private ?string $ipAddress = null;

    #[ORM\Column(length: 255, nullable: true)]
    #[Groups(['social_share:read'])] // Rempli côté serveur, pas en écriture
    private ?string $userAgent = null;

    #[ORM\Column(length: 10, nullable: true)]
    #[Groups(['social_share:read'])] // Rempli côté serveur, pas en écriture
    private ?string $country = null;

    #[ORM\Column(nullable: true)]
    #[Groups(['social_share:read', 'social_share:read:collection'])]
    private ?int $clickCount = 0;

    #[ORM\Column(type: Types::DATETIME_MUTABLE, nullable: true)]
    #[Groups(['social_share:read'])]
    private ?\DateTimeInterface $lastClickAt = null;

    public function __construct()
    {
        $this->createdAt = new \DateTime();
    }

    public function getId(): ?int
    {
        return $this->id;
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

    public function getPlatform(): ?string
    {
        return $this->platform;
    }

    public function setPlatform(string $platform): static
    {
        $this->platform = $platform;
        return $this;
    }

    public function getEntityType(): ?string
    {
        return $this->entityType;
    }

    public function setEntityType(string $entityType): static
    {
        $this->entityType = $entityType;
        return $this;
    }

    public function getEntityId(): ?string
    {
        return $this->entityId;
    }

    public function setEntityId(string $entityId): static
    {
        $this->entityId = $entityId;
        return $this;
    }

    public function getUrl(): ?string
    {
        return $this->url;
    }

    public function setUrl(?string $url): static
    {
        $this->url = $url;
        return $this;
    }

    public function getUtmParams(): ?array
    {
        return $this->utmParams;
    }

    public function setUtmParams(?array $utmParams): static
    {
        $this->utmParams = $utmParams;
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

    public function getCountry(): ?string
    {
        return $this->country;
    }

    public function setCountry(?string $country): static
    {
        $this->country = $country;
        return $this;
    }

    public function getClickCount(): ?int
    {
        return $this->clickCount;
    }

    public function setClickCount(?int $clickCount): static
    {
        $this->clickCount = $clickCount;
        return $this;
    }

    public function getLastClickAt(): ?\DateTimeInterface
    {
        return $this->lastClickAt;
    }

    public function setLastClickAt(?\DateTimeInterface $lastClickAt): static
    {
        $this->lastClickAt = $lastClickAt;
        return $this;
    }

    public function incrementClickCount(): void
    {
        $this->clickCount = ($this->clickCount ?? 0) + 1;
        $this->lastClickAt = new \DateTime();
    }

    // Méthodes de calcul pour l'API
    // =============================

    #[Groups(['social_share:read', 'social_share:read:collection'])]
    public function getPlatformName(): string
    {
        return match($this->platform) {
            'facebook' => 'Facebook',
            'twitter' => 'Twitter (X)',
            'instagram' => 'Instagram',
            'tiktok' => 'TikTok',
            'whatsapp' => 'WhatsApp',
            'telegram' => 'Telegram',
            'email' => 'Email',
            'sms' => 'SMS',
            'linkedin' => 'LinkedIn',
            'pinterest' => 'Pinterest',
            'copy' => 'Lien copié',
            default => ucfirst($this->platform)
        };
    }

    #[Groups(['social_share:read', 'social_share:read:collection'])]
    public function getEntityTypeName(): string
    {
        return match($this->entityType) {
            'product' => 'Produit',
            'livestream' => 'Live Stream',
            'user' => 'Utilisateur',
            'order' => 'Commande',
            'post' => 'Publication',
            default => ucfirst($this->entityType)
        };
    }

    #[Groups(['social_share:read', 'social_share:read:collection'])]
    public function getUserId(): ?int
    {
        return $this->user?->getId();
    }

    #[Groups(['social_share:read', 'social_share:read:collection'])]
    public function getUserEmail(): ?string
    {
        return $this->user?->getEmail();
    }

    #[Groups(['social_share:read', 'social_share:read:collection'])]
    public function isRecent(): bool
    {
        return $this->createdAt > new \DateTime('-1 hour');
    }

    #[Groups(['social_share:read', 'social_share:read:collection'])]
    public function getTimeAgo(): string
    {
        $now = new \DateTime();
        $interval = $now->diff($this->createdAt);

        if ($interval->y > 0) return $interval->y . ' an(s)';
        if ($interval->m > 0) return $interval->m . ' mois';
        if ($interval->d > 0) return $interval->d . ' jour(s)';
        if ($interval->h > 0) return $interval->h . ' heure(s)';
        if ($interval->i > 0) return $interval->i . ' minute(s)';
        
        return 'moins d\'une minute';
    }

    #[Groups(['social_share:read', 'social_share:read:collection'])]
    public function hasClicks(): bool
    {
        return $this->clickCount > 0;
    }

    public function __toString(): string
    {
        return sprintf(
            'Partage %s de %s sur %s (#%s)',
            $this->platform,
            $this->user?->getEmail() ?? 'Anonyme',
            $this->entityType,
            $this->entityId
        );
    }
}