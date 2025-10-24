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
use ApiPlatform\Doctrine\Orm\Filter\DateFilter;
use ApiPlatform\Metadata\ApiFilter;
use App\Repository\RecurringPaymentRepository;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Serializer\Annotation\Groups;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity(repositoryClass: RecurringPaymentRepository::class)]
#[ApiResource(
    operations: [
        new GetCollection(
            normalizationContext: ['groups' => ['recurring_payment:read:collection']],
            security: "is_granted('ROLE_ADMIN') or (is_granted('ROLE_USER') and object.getUser() == user)"
        ),
        new Get(
            normalizationContext: ['groups' => ['recurring_payment:read']],
            security: "is_granted('ROLE_ADMIN') or (is_granted('ROLE_USER') and object.getUser() == user)"
        ),
        new Post(
            denormalizationContext: ['groups' => ['recurring_payment:write']],
            normalizationContext: ['groups' => ['recurring_payment:read']],
            security: "is_granted('ROLE_USER')"
        ),
        new Put(
            denormalizationContext: ['groups' => ['recurring_payment:update']],
            normalizationContext: ['groups' => ['recurring_payment:read']],
            security: "is_granted('ROLE_ADMIN') or (is_granted('ROLE_USER') and object.getUser() == user and object.getStatus() in ['active', 'paused'])"
        ),
        new Patch(
            denormalizationContext: ['groups' => ['recurring_payment:update']],
            normalizationContext: ['groups' => ['recurring_payment:read']],
            security: "is_granted('ROLE_ADMIN') or (is_granted('ROLE_USER') and object.getUser() == user and object.getStatus() in ['active', 'paused'])"
        ),
        new Delete(
            security: "is_granted('ROLE_ADMIN') or (is_granted('ROLE_USER') and object.getUser() == user and object.getStatus() in ['active', 'paused'])"
        )
    ],
    normalizationContext: ['groups' => ['recurring_payment:read']],
    denormalizationContext: ['groups' => ['recurring_payment:write']]
)]
#[ApiFilter(SearchFilter::class, properties: [
    'status' => 'exact',
    'interval' => 'exact',
    'currency' => 'exact',
    'user.id' => 'exact',
    'subscription.id' => 'exact'
])]
#[ApiFilter(OrderFilter::class, properties: ['createdAt', 'updatedAt', 'nextPaymentDate', 'amount'])]
#[ApiFilter(DateFilter::class, properties: ['createdAt', 'updatedAt', 'nextPaymentDate', 'cancelledAt'])]
class RecurringPayment
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    #[Groups(['recurring_payment:read', 'recurring_payment:read:collection'])]
    private ?int $id = null;

    #[ORM\ManyToOne(targetEntity: User::class, inversedBy: 'recurringPayments')]
    #[ORM\JoinColumn(nullable: false)]
    #[Groups(['recurring_payment:read', 'recurring_payment:read:collection'])]
    private User $user;

    #[ORM\ManyToOne(targetEntity: Subscription::class, inversedBy: 'recurringPayments')]
    #[ORM\JoinColumn(nullable: false)]
    #[Groups(['recurring_payment:read', 'recurring_payment:read:collection'])]
    private Subscription $subscription;

    #[ORM\Column(type: 'decimal', precision: 10, scale: 2)]
    #[Assert\NotBlank]
    #[Assert\Positive]
    #[Groups(['recurring_payment:read', 'recurring_payment:read:collection', 'recurring_payment:write', 'recurring_payment:update'])]
    private string $amount;

    #[ORM\Column(length: 3)]
    #[Assert\NotBlank]
    #[Assert\Length(exactly: 3)]
    #[Groups(['recurring_payment:read', 'recurring_payment:read:collection', 'recurring_payment:write'])]
    private string $currency = 'EUR';

    #[ORM\Column(length: 20)]
    #[Assert\Choice(['daily', 'weekly', 'monthly', 'yearly'])]
    #[Groups(['recurring_payment:read', 'recurring_payment:read:collection', 'recurring_payment:write', 'recurring_payment:update'])]
    private string $interval = 'monthly';

    #[ORM\Column(type: 'datetime_immutable')]
    #[Groups(['recurring_payment:read', 'recurring_payment:read:collection', 'recurring_payment:update'])]
    private \DateTimeImmutable $nextPaymentDate;

    #[ORM\Column(length: 50)]
    #[Groups(['recurring_payment:read', 'recurring_payment:write'])]
    private string $paymentMethod;

    #[ORM\Column(length: 20)]
    #[Assert\Choice(['active', 'cancelled', 'failed', 'paused'])]
    #[Groups(['recurring_payment:read', 'recurring_payment:read:collection', 'recurring_payment:write', 'recurring_payment:update'])]
    private string $status = 'active';

    #[ORM\Column(type: 'integer', options: ['default' => 0])]
    #[Groups(['recurring_payment:read'])]
    private int $totalPayments = 0;

    #[ORM\Column(type: 'decimal', precision: 10, scale: 2, options: ['default' => 0])]
    #[Groups(['recurring_payment:read'])]
    private string $totalAmountPaid = '0.00';

    #[ORM\Column(type: 'json', nullable: true)]
    #[Groups(['recurring_payment:read'])]
    private ?array $paymentHistory = [];

    #[ORM\Column]
    #[Groups(['recurring_payment:read', 'recurring_payment:read:collection'])]
    private \DateTimeImmutable $createdAt;

    #[ORM\Column]
    #[Groups(['recurring_payment:read'])]
    private \DateTimeImmutable $updatedAt;

    #[ORM\Column(nullable: true)]
    #[Groups(['recurring_payment:read'])]
    private ?\DateTimeImmutable $cancelledAt = null;

    public function __construct()
    {
        $this->createdAt = new \DateTimeImmutable();
        $this->updatedAt = new \DateTimeImmutable();
        $this->nextPaymentDate = (new \DateTimeImmutable())->modify('+1 month');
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

    public function getSubscription(): Subscription
    {
        return $this->subscription;
    }

    public function setSubscription(Subscription $subscription): self
    {
        $this->subscription = $subscription;
        return $this;
    }

    public function getAmount(): string
    {
        return $this->amount;
    }

    public function setAmount(string $amount): self
    {
        $this->amount = $amount;
        return $this;
    }

    public function getCurrency(): string
    {
        return $this->currency;
    }

    public function setCurrency(string $currency): self
    {
        $this->currency = $currency;
        return $this;
    }

    public function getInterval(): string
    {
        return $this->interval;
    }

    public function setInterval(string $interval): self
    {
        $this->interval = $interval;
        return $this;
    }

    public function getNextPaymentDate(): \DateTimeImmutable
    {
        return $this->nextPaymentDate;
    }

    public function setNextPaymentDate(\DateTimeImmutable $nextPaymentDate): self
    {
        $this->nextPaymentDate = $nextPaymentDate;
        return $this;
    }

    public function getPaymentMethod(): string
    {
        return $this->paymentMethod;
    }

    public function setPaymentMethod(string $paymentMethod): self
    {
        $this->paymentMethod = $paymentMethod;
        return $this;
    }

    public function getStatus(): string
    {
        return $this->status;
    }

    public function setStatus(string $status): self
    {
        $this->status = $status;
        
        if ($status === 'cancelled' && $this->cancelledAt === null) {
            $this->cancelledAt = new \DateTimeImmutable();
        }
        
        return $this;
    }

    public function getTotalPayments(): int
    {
        return $this->totalPayments;
    }

    public function incrementTotalPayments(): self
    {
        $this->totalPayments++;
        return $this;
    }

    public function getTotalAmountPaid(): string
    {
        return $this->totalAmountPaid;
    }

    public function addToTotalAmountPaid(string $amount): self
    {
        $this->totalAmountPaid = bcadd($this->totalAmountPaid, $amount, 2);
        return $this;
    }

    public function getPaymentHistory(): ?array
    {
        return $this->paymentHistory;
    }

    public function addPaymentToHistory(array $paymentData): self
    {
        $this->paymentHistory[] = array_merge($paymentData, [
            'date' => (new \DateTimeImmutable())->format('Y-m-d H:i:s')
        ]);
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

    public function getCancelledAt(): ?\DateTimeImmutable
    {
        return $this->cancelledAt;
    }

    public function cancel(): self
    {
        $this->status = 'cancelled';
        $this->cancelledAt = new \DateTimeImmutable();
        return $this;
    }

    #[Groups(['recurring_payment:read', 'recurring_payment:read:collection'])]
    public function isActive(): bool
    {
        return $this->status === 'active';
    }

    #[Groups(['recurring_payment:read', 'recurring_payment:read:collection'])]
    public function isCancelled(): bool
    {
        return $this->status === 'cancelled';
    }

    #[Groups(['recurring_payment:read', 'recurring_payment:read:collection'])]
    public function isModifiable(): bool
    {
        return in_array($this->status, ['active', 'paused']);
    }
    
    // Alias for backward compatibility
    public function canBeModified(): bool
    {
        return $this->isModifiable();
    }

    #[Groups(['recurring_payment:read', 'recurring_payment:read:collection'])]
    public function getStatusLabel(): string
    {
        return match($this->status) {
            'active' => 'Actif',
            'cancelled' => 'Annulé',
            'failed' => 'Échoué',
            'paused' => 'En pause',
            default => $this->status
        };
    }

    public function processPayment(): bool
    {
        if ($this->status !== 'active') {
            return false;
        }

        // Logique de traitement du paiement ici
        // Cette méthode devrait appeler le service de paiement approprié
        
        $paymentSuccessful = true; // Remplacer par l'appel réel au service de paiement
        
        if ($paymentSuccessful) {
            $this->totalPayments++;
            $this->totalAmountPaid = bcadd($this->totalAmountPaid, $this->amount, 2);
            
            // Planifier le prochain paiement
            $this->nextPaymentDate = $this->calculateNextPaymentDate();
            
            // Enregistrer l'historique du paiement
            $this->addPaymentToHistory([
                'amount' => $this->amount,
                'currency' => $this->currency,
                'status' => 'completed'
            ]);
            
            return true;
        }
        
        // En cas d'échec du paiement
        $this->addPaymentToHistory([
            'amount' => $this->amount,
            'currency' => $this->currency,
            'status' => 'failed'
        ]);
        
        return false;
    }
    
    private function calculateNextPaymentDate(): \DateTimeImmutable
    {
        $interval = $this->getDateInterval();
        return $this->nextPaymentDate->add($interval);
    }
    
    private function getDateInterval(): \DateInterval
    {
        switch ($this->interval) {
            case 'daily':
                return new \DateInterval('P1D');
            case 'weekly':
                return new \DateInterval('P1W');
            case 'yearly':
                return new \DateInterval('P1Y');
            case 'monthly':
            default:
                return new \DateInterval('P1M');
        }
    }

    public function __toString(): string
    {
        return 'Paiement récurrent #' . $this->id;
    }
}