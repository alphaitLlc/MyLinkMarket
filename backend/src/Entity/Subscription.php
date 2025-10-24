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
use ApiPlatform\Doctrine\Orm\Filter\OrderFilter;
use ApiPlatform\Metadata\ApiFilter;
use App\Repository\SubscriptionRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Serializer\Annotation\Groups;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity(repositoryClass: SubscriptionRepository::class)]
#[ApiResource(
    operations: [
        new GetCollection(
            normalizationContext: ['groups' => ['subscription:read:collection']],
            security: "is_granted('ROLE_ADMIN')",
            order: ['createdAt' => 'DESC']
        ),
        new Get(
            normalizationContext: ['groups' => ['subscription:read']],
            security: "is_granted('ROLE_ADMIN') or (is_granted('ROLE_USER') and object.getUser() == user)"
        ),
        new Post(
            denormalizationContext: ['groups' => ['subscription:write']],
            normalizationContext: ['groups' => ['subscription:read']],
            security: "is_granted('ROLE_ADMIN')",
            validationContext: ['groups' => ['subscription:write']]
        ),
        new Put(
            denormalizationContext: ['groups' => ['subscription:update']],
            normalizationContext: ['groups' => ['subscription:read']],
            security: "is_granted('ROLE_ADMIN') or (is_granted('ROLE_USER') and object.getUser() == user)"
        ),
        new Patch(
            denormalizationContext: ['groups' => ['subscription:update']],
            normalizationContext: ['groups' => ['subscription:read']],
            security: "is_granted('ROLE_ADMIN') or (is_granted('ROLE_USER') and object.getUser() == user)"
        ),
        new Delete(
            security: "is_granted('ROLE_ADMIN')"
        )
    ],
    normalizationContext: ['groups' => ['subscription:read']],
    denormalizationContext: ['groups' => ['subscription:write']]
)]
#[ApiFilter(SearchFilter::class, properties: [
    'user.id' => 'exact',
    'user.email' => 'partial',
    'plan' => 'exact',
    'status' => 'exact',
    'billingCycle' => 'exact',
    'currency' => 'exact',
])]
#[ApiFilter(DateFilter::class, properties: ['startsAt', 'endsAt', 'cancelledAt', 'createdAt', 'updatedAt'])]
#[ApiFilter(RangeFilter::class, properties: ['price'])]
#[ApiFilter(OrderFilter::class, properties: ['createdAt', 'updatedAt', 'price', 'startsAt', 'endsAt'])]
class Subscription
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    #[Groups(['subscription:read', 'subscription:read:collection', 'user:read'])]
    private ?int $id = null;

    #[ORM\ManyToOne(targetEntity: User::class, inversedBy: 'subscriptions')]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    #[Assert\NotNull(groups: ['subscription:write'])]
    #[Groups(['subscription:read', 'subscription:read:collection', 'subscription:write'])]
    private User $user;

    #[ORM\Column(length: 50)]
    #[Assert\NotBlank(groups: ['subscription:write'])]
    #[Assert\Choice(
        choices: ['free', 'basic', 'premium', 'enterprise', 'custom'],
        groups: ['subscription:write']
    )]
    #[Groups(['subscription:read', 'subscription:read:collection', 'subscription:write', 'subscription:update', 'user:read'])]
    private string $plan = 'free';

    #[ORM\Column(length: 20)]
    #[Assert\NotBlank(groups: ['subscription:write'])]
    #[Assert\Choice(
        choices: ['active', 'pending', 'cancelled', 'expired', 'paused', 'trial'],
        groups: ['subscription:write']
    )]
    #[Groups(['subscription:read', 'subscription:read:collection', 'subscription:write', 'subscription:update', 'user:read'])]
    private string $status = 'pending';

    #[ORM\Column(type: 'decimal', precision: 10, scale: 2)]
    #[Assert\NotBlank(groups: ['subscription:write'])]
    #[Assert\PositiveOrZero(groups: ['subscription:write'])]
    #[Groups(['subscription:read', 'subscription:read:collection', 'subscription:write', 'subscription:update', 'user:read'])]
    private string $price = '0.00';

    #[ORM\Column(length: 3)]
    #[Assert\NotBlank(groups: ['subscription:write'])]
    #[Assert\Length(exactly: 3, groups: ['subscription:write'])]
    #[Assert\Choice(
        choices: ['EUR', 'USD', 'GBP', 'JPY', 'CAD', 'AUD', 'CHF'],
        groups: ['subscription:write']
    )]
    #[Groups(['subscription:read', 'subscription:read:collection', 'subscription:write', 'subscription:update', 'user:read'])]
    private string $currency = 'EUR';

    #[ORM\Column(length: 20)]
    #[Assert\NotBlank(groups: ['subscription:write'])]
    #[Assert\Choice(
        choices: ['monthly', 'yearly', 'lifetime', 'quarterly'],
        groups: ['subscription:write']
    )]
    #[Groups(['subscription:read', 'subscription:read:collection', 'subscription:write', 'subscription:update', 'user:read'])]
    private string $billingCycle = 'monthly';

    #[ORM\Column(type: 'datetime_immutable')]
    #[Groups(['subscription:read', 'subscription:read:collection', 'subscription:write', 'user:read'])]
    private \DateTimeImmutable $startsAt;

    #[ORM\Column(type: 'datetime_immutable', nullable: true)]
    #[Groups(['subscription:read', 'subscription:read:collection', 'subscription:write', 'user:read'])]
    private ?\DateTimeImmutable $endsAt = null;

    #[ORM\Column(type: 'datetime_immutable', nullable: true)]
    #[Groups(['subscription:read', 'subscription:read:collection'])]
    private ?\DateTimeImmutable $cancelledAt = null;

    #[ORM\Column(type: 'boolean')]
    #[Groups(['subscription:read', 'subscription:write', 'subscription:update', 'user:read'])]
    private bool $autoRenew = true;

    #[ORM\Column(type: 'json', nullable: true)]
    #[Groups(['subscription:read', 'subscription:write', 'subscription:update', 'user:read'])]
    private ?array $features = [];

    #[ORM\Column]
    #[Groups(['subscription:read', 'subscription:read:collection'])]
    private \DateTimeImmutable $createdAt;

    #[ORM\Column]
    #[Groups(['subscription:read', 'subscription:read:collection'])]
    private \DateTimeImmutable $updatedAt;

    #[ORM\OneToMany(mappedBy: 'subscription', targetEntity: RecurringPayment::class)]
    #[Groups(['subscription:read'])]
    private Collection $recurringPayments;

    #[ORM\Column(type: 'integer', nullable: true)]
    #[Assert\PositiveOrZero(groups: ['subscription:write'])]
    #[Groups(['subscription:read', 'subscription:write', 'subscription:update', 'user:read'])]
    private ?int $trialDays = null;

    #[ORM\Column(type: 'datetime_immutable', nullable: true)]
    #[Groups(['subscription:read', 'subscription:read:collection'])]
    private ?\DateTimeImmutable $trialEndsAt = null;

    #[ORM\Column(type: 'string', length: 100, nullable: true)]
    #[Groups(['subscription:read', 'subscription:write', 'subscription:update'])]
    private ?string $paymentMethodId = null;

    #[ORM\Column(type: 'string', length: 255, nullable: true)]
    #[Groups(['subscription:read'])]
    private ?string $stripeSubscriptionId = null;

    #[ORM\Column(type: 'string', length: 255, nullable: true)]
    #[Groups(['subscription:read'])]
    private ?string $paypalSubscriptionId = null;

    public function __construct()
    {
        $this->createdAt = new \DateTimeImmutable();
        $this->updatedAt = new \DateTimeImmutable();
        $this->startsAt = new \DateTimeImmutable();
        $this->recurringPayments = new ArrayCollection();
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
        $this->updatedAt = new \DateTimeImmutable();
        return $this;
    }

    public function getPlan(): string
    {
        return $this->plan;
    }

    public function setPlan(string $plan): self
    {
        $this->plan = $plan;
        $this->updatedAt = new \DateTimeImmutable();
        return $this;
    }

    public function getStatus(): string
    {
        return $this->status;
    }

    public function setStatus(string $status): self
    {
        $this->status = $status;
        $this->updatedAt = new \DateTimeImmutable();
        return $this;
    }

    public function getPrice(): string
    {
        return $this->price;
    }

    public function setPrice(string $price): self
    {
        $this->price = $price;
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

    public function getBillingCycle(): string
    {
        return $this->billingCycle;
    }

    public function setBillingCycle(string $billingCycle): self
    {
        $this->billingCycle = $billingCycle;
        $this->updatedAt = new \DateTimeImmutable();
        return $this;
    }

    public function getStartsAt(): \DateTimeImmutable
    {
        return $this->startsAt;
    }

    public function setStartsAt(\DateTimeImmutable $startsAt): self
    {
        $this->startsAt = $startsAt;
        $this->updatedAt = new \DateTimeImmutable();
        return $this;
    }

    public function getEndsAt(): ?\DateTimeImmutable
    {
        return $this->endsAt;
    }

    public function setEndsAt(?\DateTimeImmutable $endsAt): self
    {
        $this->endsAt = $endsAt;
        $this->updatedAt = new \DateTimeImmutable();
        return $this;
    }

    public function getCancelledAt(): ?\DateTimeImmutable
    {
        return $this->cancelledAt;
    }

    public function setCancelledAt(?\DateTimeImmutable $cancelledAt): self
    {
        $this->cancelledAt = $cancelledAt;
        $this->updatedAt = new \DateTimeImmutable();
        return $this;
    }

    public function isAutoRenew(): bool
    {
        return $this->autoRenew;
    }

    public function setAutoRenew(bool $autoRenew): self
    {
        $this->autoRenew = $autoRenew;
        $this->updatedAt = new \DateTimeImmutable();
        return $this;
    }

    public function getFeatures(): ?array
    {
        return $this->features;
    }

    public function setFeatures(?array $features): self
    {
        $this->features = $features;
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

    public function getTrialDays(): ?int
    {
        return $this->trialDays;
    }

    public function setTrialDays(?int $trialDays): self
    {
        $this->trialDays = $trialDays;
        $this->updatedAt = new \DateTimeImmutable();
        return $this;
    }

    public function getTrialEndsAt(): ?\DateTimeImmutable
    {
        return $this->trialEndsAt;
    }

    public function setTrialEndsAt(?\DateTimeImmutable $trialEndsAt): self
    {
        $this->trialEndsAt = $trialEndsAt;
        $this->updatedAt = new \DateTimeImmutable();
        return $this;
    }

    public function getPaymentMethodId(): ?string
    {
        return $this->paymentMethodId;
    }

    public function setPaymentMethodId(?string $paymentMethodId): self
    {
        $this->paymentMethodId = $paymentMethodId;
        $this->updatedAt = new \DateTimeImmutable();
        return $this;
    }

    public function getStripeSubscriptionId(): ?string
    {
        return $this->stripeSubscriptionId;
    }

    public function setStripeSubscriptionId(?string $stripeSubscriptionId): self
    {
        $this->stripeSubscriptionId = $stripeSubscriptionId;
        $this->updatedAt = new \DateTimeImmutable();
        return $this;
    }

    public function getPaypalSubscriptionId(): ?string
    {
        return $this->paypalSubscriptionId;
    }

    public function setPaypalSubscriptionId(?string $paypalSubscriptionId): self
    {
        $this->paypalSubscriptionId = $paypalSubscriptionId;
        $this->updatedAt = new \DateTimeImmutable();
        return $this;
    }

    /**
     * @return Collection|RecurringPayment[]
     */
    public function getRecurringPayments(): Collection
    {
        return $this->recurringPayments;
    }

    public function addRecurringPayment(RecurringPayment $recurringPayment): self
    {
        if (!$this->recurringPayments->contains($recurringPayment)) {
            $this->recurringPayments[] = $recurringPayment;
            $recurringPayment->setSubscription($this);
        }

        return $this;
    }

    public function removeRecurringPayment(RecurringPayment $recurringPayment): self
    {
        if ($this->recurringPayments->removeElement($recurringPayment)) {
            if ($recurringPayment->getSubscription() === $this) {
                $recurringPayment->setSubscription(null);
            }
        }

        return $this;
    }

    // Business Logic Methods
    // ======================

    public function hasFeature(string $feature): bool
    {
        return in_array($feature, $this->features ?? [], true);
    }

    public function addFeature(string $feature): self
    {
        if (!in_array($feature, $this->features ?? [], true)) {
            $this->features[] = $feature;
            $this->updatedAt = new \DateTimeImmutable();
        }
        return $this;
    }

    public function removeFeature(string $feature): self
    {
        $key = array_search($feature, $this->features ?? [], true);
        if ($key !== false) {
            unset($this->features[$key]);
            $this->features = array_values($this->features);
            $this->updatedAt = new \DateTimeImmutable();
        }
        return $this;
    }

    public function isActive(): bool
    {
        return $this->status === 'active' || $this->status === 'trial';
    }

    public function isExpired(): bool
    {
        return $this->status === 'expired' || 
               ($this->endsAt !== null && $this->endsAt < new \DateTimeImmutable());
    }

    public function isTrial(): bool
    {
        return $this->status === 'trial';
    }

    public function isTrialActive(): bool
    {
        return $this->isTrial() && 
               $this->trialEndsAt !== null && 
               $this->trialEndsAt > new \DateTimeImmutable();
    }

    public function cancel(): self
    {
        $this->status = 'cancelled';
        $this->cancelledAt = new \DateTimeImmutable();
        $this->autoRenew = false;
        $this->updatedAt = new \DateTimeImmutable();
        
        if ($this->billingCycle !== 'lifetime' && $this->autoRenew) {
            $this->endsAt = new \DateTimeImmutable();
        }
        
        return $this;
    }

    public function activate(): self
    {
        $this->status = 'active';
        $this->startsAt = new \DateTimeImmutable();
        $this->updatedAt = new \DateTimeImmutable();
        
        if ($this->billingCycle === 'lifetime') {
            $this->endsAt = null;
        } else {
            $this->updateNextBillingDate();
        }
        
        return $this;
    }

    public function startTrial(int $days): self
    {
        $this->status = 'trial';
        $this->trialDays = $days;
        $this->trialEndsAt = (new \DateTimeImmutable())->add(new \DateInterval("P{$days}D"));
        $this->startsAt = new \DateTimeImmutable();
        $this->updatedAt = new \DateTimeImmutable();
        
        return $this;
    }

    public function updateNextBillingDate(): void
    {
        if ($this->billingCycle === 'lifetime') {
            return;
        }

        $interval = match($this->billingCycle) {
            'yearly' => 'P1Y',
            'quarterly' => 'P3M',
            default => 'P1M'
        };
        
        $this->endsAt = (new \DateTimeImmutable())->add(new \DateInterval($interval));
        $this->updatedAt = new \DateTimeImmutable();
    }

    public function getDaysRemaining(): ?int
    {
        if ($this->billingCycle === 'lifetime' || $this->endsAt === null) {
            return null;
        }

        $now = new \DateTimeImmutable();
        if ($now > $this->endsAt) {
            return 0;
        }

        return $this->endsAt->diff($now)->days;
    }

    public function getTrialDaysRemaining(): ?int
    {
        if (!$this->isTrial() || $this->trialEndsAt === null) {
            return null;
        }

        $now = new \DateTimeImmutable();
        if ($now > $this->trialEndsAt) {
            return 0;
        }

        return $this->trialEndsAt->diff($now)->days;
    }

    // API Calculated Properties
    // ========================

    #[Groups(['subscription:read', 'subscription:read:collection', 'user:read'])]
    public function getFormattedPrice(): string
    {
        return number_format((float) $this->price, 2, ',', ' ') . ' ' . $this->currency;
    }

    #[Groups(['subscription:read', 'subscription:read:collection', 'user:read'])]
    public function getPlanName(): string
    {
        return match($this->plan) {
            'free' => 'Gratuit',
            'basic' => 'Basique',
            'premium' => 'Premium',
            'enterprise' => 'Entreprise',
            'custom' => 'Personnalisé',
            default => ucfirst($this->plan)
        };
    }

    #[Groups(['subscription:read', 'subscription:read:collection', 'user:read'])]
    public function getBillingCycleName(): string
    {
        return match($this->billingCycle) {
            'monthly' => 'Mensuel',
            'yearly' => 'Annuel',
            'quarterly' => 'Trimestriel',
            'lifetime' => 'À vie',
            default => ucfirst($this->billingCycle)
        };
    }

    #[Groups(['subscription:read', 'subscription:read:collection', 'user:read'])]
    public function getStatusName(): string
    {
        return match($this->status) {
            'active' => 'Actif',
            'pending' => 'En attente',
            'cancelled' => 'Annulé',
            'expired' => 'Expiré',
            'paused' => 'En pause',
            'trial' => 'Essai gratuit',
            default => ucfirst($this->status)
        };
    }

    #[Groups(['subscription:read', 'subscription:read:collection', 'user:read'])]
    public function getUserId(): ?int
    {
        return $this->user->getId();
    }

    #[Groups(['subscription:read', 'subscription:read:collection', 'user:read'])]
    public function getUserEmail(): ?string
    {
        return $this->user->getEmail();
    }

    #[Groups(['subscription:read', 'subscription:read:collection', 'user:read'])]
    public function getCurrencySymbol(): string
    {
        return match($this->currency) {
            'EUR' => '€',
            'USD' => '$',
            'GBP' => '£',
            'JPY' => '¥',
            'CAD' => 'C$',
            'AUD' => 'A$',
            'CHF' => 'CHF',
            default => $this->currency
        };
    }

    #[Groups(['subscription:read', 'subscription:read:collection', 'user:read'])]
    public function getNextBillingDate(): ?\DateTimeImmutable
    {
        if ($this->billingCycle === 'lifetime') {
            return null;
        }

        return $this->endsAt;
    }

    #[Groups(['subscription:read', 'subscription:read:collection', 'user:read'])]
    public function getTotalValue(): float
    {
        if ($this->billingCycle === 'lifetime') {
            return (float) $this->price;
        }

        // Calcul approximatif de la valeur totale basé sur la durée
        $multiplier = match($this->billingCycle) {
            'yearly' => 1,
            'quarterly' => 4,
            default => 12 // monthly
        };

        return (float) $this->price * $multiplier;
    }

    #[Groups(['subscription:read', 'subscription:read:collection', 'user:read'])]
    public function getTotalValueFormatted(): string
    {
        return number_format($this->getTotalValue(), 2, ',', ' ') . ' ' . $this->currency;
    }

    #[Groups(['subscription:read', 'subscription:read:collection', 'user:read'])]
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

    #[Groups(['subscription:read', 'subscription:read:collection', 'user:read'])]
    public function isRecentlyCreated(): bool
    {
        return $this->createdAt > new \DateTimeImmutable('-1 hour');
    }

    public function __toString(): string
    {
        return sprintf(
            'Abonnement %s de %s - %s/%s',
            $this->plan,
            $this->user->getEmail(),
            $this->price,
            $this->currency
        );
    }
}