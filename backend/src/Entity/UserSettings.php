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
use App\Repository\UserSettingsRepository;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Serializer\Annotation\Groups;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity(repositoryClass: UserSettingsRepository::class)]
#[ApiResource(
    operations: [
        new GetCollection(
            normalizationContext: ['groups' => ['user_settings:read:collection']],
            security: "is_granted('ROLE_ADMIN')",
            order: ['updatedAt' => 'DESC']
        ),
        new Get(
            normalizationContext: ['groups' => ['user_settings:read']],
            security: "is_granted('ROLE_ADMIN') or (is_granted('ROLE_USER') and object.getUser() == user)"
        ),
        new Post(
            denormalizationContext: ['groups' => ['user_settings:write']],
            normalizationContext: ['groups' => ['user_settings:read']],
            security: "is_granted('ROLE_ADMIN')",
            validationContext: ['groups' => ['user_settings:write']]
        ),
        new Put(
            denormalizationContext: ['groups' => ['user_settings:update']],
            normalizationContext: ['groups' => ['user_settings:read']],
            security: "is_granted('ROLE_ADMIN') or (is_granted('ROLE_USER') and object.getUser() == user)"
        ),
        new Patch(
            denormalizationContext: ['groups' => ['user_settings:update']],
            normalizationContext: ['groups' => ['user_settings:read']],
            security: "is_granted('ROLE_ADMIN') or (is_granted('ROLE_USER') and object.getUser() == user)"
        ),
        new Delete(
            security: "is_granted('ROLE_ADMIN')"
        )
    ],
    normalizationContext: ['groups' => ['user_settings:read']],
    denormalizationContext: ['groups' => ['user_settings:write']]
)]
#[ApiFilter(SearchFilter::class, properties: [
    'user.id' => 'exact',
    'user.email' => 'partial',
    'language' => 'exact',
    'currency' => 'exact',
    'theme' => 'exact',
])]
#[ApiFilter(OrderFilter::class, properties: ['updatedAt', 'language', 'currency'])]
class UserSettings
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    #[Groups(['user_settings:read', 'user_settings:read:collection'])]
    private ?int $id = null;

    #[ORM\OneToOne(inversedBy: 'settings', targetEntity: User::class, cascade: ['persist'])]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    #[Assert\NotNull(groups: ['user_settings:write'])]
    #[Groups(['user_settings:read', 'user_settings:read:collection'])]
    private ?User $user = null;

    #[ORM\Column(type: 'json')]
    #[Assert\NotNull(groups: ['user_settings:write'])]
    #[Groups(['user_settings:read', 'user_settings:write', 'user_settings:update'])]
    private array $notifications = [
        'email' => true,
        'sms' => true,
        'push' => true,
        'orderUpdates' => true,
        'promotions' => true,
        'newProducts' => true,
        'securityAlerts' => true,
        'socialActivities' => true,
        'newsletter' => false,
        'marketing' => false
    ];

    #[ORM\Column(type: 'json')]
    #[Assert\NotNull(groups: ['user_settings:write'])]
    #[Groups(['user_settings:read', 'user_settings:write', 'user_settings:update'])]
    private array $privacy = [
        'showEmail' => false,
        'showPhone' => false,
        'showAddress' => false,
        'showBirthdate' => false,
        'showOnlineStatus' => true,
        'profileVisible' => true,
        'searchEngineIndexing' => false,
        'dataSharing' => false,
        'locationTracking' => false
    ];

    #[ORM\Column(length: 10)]
    #[Assert\NotBlank(groups: ['user_settings:write'])]
    #[Assert\Choice(
        choices: ['fr', 'en', 'es', 'de', 'it', 'pt', 'ru', 'zh', 'ja', 'ar'],
        groups: ['user_settings:write']
    )]
    #[Groups(['user_settings:read', 'user_settings:read:collection', 'user_settings:write', 'user_settings:update'])]
    private string $language = 'fr';

    #[ORM\Column(length: 3)]
    #[Assert\NotBlank(groups: ['user_settings:write'])]
    #[Assert\Choice(
        choices: ['EUR', 'USD', 'GBP', 'JPY', 'CAD', 'AUD', 'CHF', 'CNY', 'SEK', 'NOK'],
        groups: ['user_settings:write']
    )]
    #[Groups(['user_settings:read', 'user_settings:read:collection', 'user_settings:write', 'user_settings:update'])]
    private string $currency = 'EUR';

    #[ORM\Column(length: 10)]
    #[Assert\NotBlank(groups: ['user_settings:write'])]
    #[Assert\Choice(
        choices: ['system', 'light', 'dark', 'auto'],
        groups: ['user_settings:write']
    )]
    #[Groups(['user_settings:read', 'user_settings:write', 'user_settings:update'])]
    private string $theme = 'system';

    #[ORM\Column(type: 'datetime_immutable')]
    #[Groups(['user_settings:read', 'user_settings:read:collection'])]
    private \DateTimeImmutable $updatedAt;

    #[ORM\Column(type: 'json', nullable: true)]
    #[Groups(['user_settings:read', 'user_settings:write', 'user_settings:update'])]
    private ?array $preferences = [
        'itemsPerPage' => 20,
        'defaultView' => 'grid',
        'animationEffects' => true,
        'reduceMotion' => false,
        'highContrast' => false,
        'fontSize' => 'normal',
        'timeFormat' => '24h',
        'dateFormat' => 'dd/MM/yyyy'
    ];

    #[ORM\Column(type: 'json', nullable: true)]
    #[Groups(['user_settings:read', 'user_settings:write', 'user_settings:update'])]
    private ?array $communication = [
        'emailFrequency' => 'daily',
        'notificationSound' => true,
        'vibration' => false,
        'readReceipts' => true,
        'typingIndicators' => true
    ];

    public function __construct()
    {
        $this->updatedAt = new \DateTimeImmutable();
    }

    // Getters and Setters
    // ===================

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getUser(): ?User
    {
        return $this->user;
    }

    public function setUser(?User $user): self
    {
        $this->user = $user;
        return $this;
    }

    public function getNotifications(): array
    {
        return $this->notifications;
    }

    public function setNotifications(array $notifications): self
    {
        $this->notifications = $notifications;
        $this->updatedAt = new \DateTimeImmutable();
        return $this;
    }

    public function getNotification(string $key, bool $default = false): bool
    {
        return $this->notifications[$key] ?? $default;
    }

    public function setNotification(string $key, bool $value): self
    {
        $this->notifications[$key] = $value;
        $this->updatedAt = new \DateTimeImmutable();
        return $this;
    }

    public function getPrivacy(): array
    {
        return $this->privacy;
    }

    public function setPrivacy(array $privacy): self
    {
        $this->privacy = $privacy;
        $this->updatedAt = new \DateTimeImmutable();
        return $this;
    }

    public function getPrivacySetting(string $key, bool $default = false): bool
    {
        return $this->privacy[$key] ?? $default;
    }

    public function setPrivacySetting(string $key, bool $value): self
    {
        $this->privacy[$key] = $value;
        $this->updatedAt = new \DateTimeImmutable();
        return $this;
    }

    public function getLanguage(): string
    {
        return $this->language;
    }

    public function setLanguage(string $language): self
    {
        $this->language = $language;
        $this->updatedAt = new \DateTimeImmutable();
        return $this;
    }

    public function getCurrency(): string
    {
        return $this->currency;
    }

    public function setCurrency(string $currency): self
    {
        $this->currency = $currency;
        $this->updatedAt = new \DateTimeImmutable();
        return $this;
    }

    public function getTheme(): string
    {
        return $this->theme;
    }

    public function setTheme(string $theme): self
    {
        $this->theme = $theme;
        $this->updatedAt = new \DateTimeImmutable();
        return $this;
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

    public function getPreferences(): ?array
    {
        return $this->preferences;
    }

    public function setPreferences(?array $preferences): self
    {
        $this->preferences = $preferences;
        $this->updatedAt = new \DateTimeImmutable();
        return $this;
    }

    public function getPreference(string $key, $default = null)
    {
        return $this->preferences[$key] ?? $default;
    }

    public function setPreference(string $key, $value): self
    {
        $this->preferences[$key] = $value;
        $this->updatedAt = new \DateTimeImmutable();
        return $this;
    }

    public function getCommunication(): ?array
    {
        return $this->communication;
    }

    public function setCommunication(?array $communication): self
    {
        $this->communication = $communication;
        $this->updatedAt = new \DateTimeImmutable();
        return $this;
    }

    public function getCommunicationSetting(string $key, $default = null)
    {
        return $this->communication[$key] ?? $default;
    }

    public function setCommunicationSetting(string $key, $value): self
    {
        $this->communication[$key] = $value;
        $this->updatedAt = new \DateTimeImmutable();
        return $this;
    }

    // Business Logic Methods
    // ======================

    public function enableAllNotifications(): self
    {
        foreach ($this->notifications as $key => $value) {
            $this->notifications[$key] = true;
        }
        $this->updatedAt = new \DateTimeImmutable();
        return $this;
    }

    public function disableAllNotifications(): self
    {
        foreach ($this->notifications as $key => $value) {
            $this->notifications[$key] = false;
        }
        $this->updatedAt = new \DateTimeImmutable();
        return $this;
    }

    public function maximizePrivacy(): self
    {
        foreach ($this->privacy as $key => $value) {
            $this->privacy[$key] = false;
        }
        $this->updatedAt = new \DateTimeImmutable();
        return $this;
    }

    public function minimizePrivacy(): self
    {
        foreach ($this->privacy as $key => $value) {
            $this->privacy[$key] = true;
        }
        $this->updatedAt = new \DateTimeImmutable();
        return $this;
    }

    public function isNotificationEnabled(string $type): bool
    {
        return $this->getNotification($type, false);
    }

    public function isPrivacyEnabled(string $setting): bool
    {
        return $this->getPrivacySetting($setting, false);
    }

    // API Calculated Properties
    // ========================

    #[Groups(['user_settings:read', 'user_settings:read:collection'])]
    public function getUserId(): ?int
    {
        return $this->user?->getId();
    }

    #[Groups(['user_settings:read', 'user_settings:read:collection'])]
    public function getUserEmail(): ?string
    {
        return $this->user?->getEmail();
    }

    #[Groups(['user_settings:read', 'user_settings:read:collection'])]
    public function getLanguageName(): string
    {
        $languages = [
            'fr' => 'Français',
            'en' => 'English',
            'es' => 'Español',
            'de' => 'Deutsch',
            'it' => 'Italiano',
            'pt' => 'Português',
            'ru' => 'Русский',
            'zh' => '中文',
            'ja' => '日本語',
            'ar' => 'العربية'
        ];

        return $languages[$this->language] ?? $this->language;
    }

    #[Groups(['user_settings:read', 'user_settings:read:collection'])]
    public function getCurrencySymbol(): string
    {
        $symbols = [
            'EUR' => '€',
            'USD' => '$',
            'GBP' => '£',
            'JPY' => '¥',
            'CAD' => 'C$',
            'AUD' => 'A$',
            'CHF' => 'CHF',
            'CNY' => '¥',
            'SEK' => 'kr',
            'NOK' => 'kr'
        ];

        return $symbols[$this->currency] ?? $this->currency;
    }

    #[Groups(['user_settings:read', 'user_settings:read:collection'])]
    public function getThemeName(): string
    {
        $themes = [
            'system' => 'Système',
            'light' => 'Clair',
            'dark' => 'Sombre',
            'auto' => 'Automatique'
        ];

        return $themes[$this->theme] ?? $this->theme;
    }

    #[Groups(['user_settings:read', 'user_settings:read:collection'])]
    public function getEnabledNotificationsCount(): int
    {
        return count(array_filter($this->notifications));
    }

    #[Groups(['user_settings:read', 'user_settings:read:collection'])]
    public function getTotalNotificationsCount(): int
    {
        return count($this->notifications);
    }

    #[Groups(['user_settings:read', 'user_settings:read:collection'])]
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

    #[Groups(['user_settings:read', 'user_settings:read:collection'])]
    public function isRecentlyUpdated(): bool
    {
        return $this->updatedAt > new \DateTimeImmutable('-1 hour');
    }

    #[Groups(['user_settings:read'])]
    public function getNotificationSummary(): string
    {
        $enabled = $this->getEnabledNotificationsCount();
        $total = $this->getTotalNotificationsCount();

        return "{$enabled}/{$total} notifications activées";
    }

    public function __toString(): string
    {
        return sprintf(
            'Paramètres de %s',
            $this->user?->getEmail() ?? 'Utilisateur inconnu'
        );
    }
}