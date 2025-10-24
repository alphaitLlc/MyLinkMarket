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
use ApiPlatform\Metadata\ApiFilter;
use App\Repository\PaymentRepository;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Serializer\Annotation\Groups;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity(repositoryClass: PaymentRepository::class)]
#[ApiResource(
    operations: [
        new Get(
            normalizationContext: ['groups' => ['payment:read', 'payment:item']]
        ),
        new GetCollection(
            normalizationContext: ['groups' => ['payment:read']]
        ),
        new Post(
            denormalizationContext: ['groups' => ['payment:write']],
            security: "is_granted('ROLE_ADMIN') or is_granted('ROLE_USER')"
        ),
        new Put(
            denormalizationContext: ['groups' => ['payment:write']],
            security: "is_granted('ROLE_ADMIN')"
        ),
        new Patch(
            denormalizationContext: ['groups' => ['payment:write']],
            security: "is_granted('ROLE_ADMIN')"
        ),
        new Delete(
            security: "is_granted('ROLE_ADMIN')"
        )
    ],
    normalizationContext: ['groups' => ['payment:read']],
    denormalizationContext: ['groups' => ['payment:write']]
)]
#[ApiFilter(SearchFilter::class, properties: [
    'order.id' => 'exact',
    'status' => 'exact',
    'method' => 'exact',
    'transactionId' => 'partial'
])]
class Payment
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    #[Groups(['payment:read', 'order:read'])]
    private ?int $id = null;

    #[ORM\ManyToOne(targetEntity: Order::class, inversedBy: 'payments')]
    #[ORM\JoinColumn(nullable: false)]
    #[Groups(['payment:read', 'payment:write'])]
    #[Assert\NotBlank]
    private Order $order;

    #[ORM\Column(type: 'decimal', precision: 10, scale: 2)]
    #[Groups(['payment:read', 'payment:write', 'order:read'])]
    #[Assert\NotBlank]
    #[Assert\Positive]
    private string $amount;

    #[ORM\Column(length: 3)]
    #[Groups(['payment:read', 'payment:write', 'order:read'])]
    #[Assert\NotBlank]
    #[Assert\Length(exactly: 3)]
    private string $currency = 'EUR';

    #[ORM\Column(length: 20)]
    #[Groups(['payment:read', 'payment:write', 'order:read'])]
    #[Assert\Choice(['credit_card', 'paypal', 'bank_transfer', 'stripe', 'other'])]
    private string $method = 'credit_card';

    #[ORM\Column(length: 20)]
    #[Groups(['payment:read', 'payment:write', 'order:read'])]
    #[Assert\Choice(['pending', 'completed', 'failed', 'refunded', 'partially_refunded', 'cancelled'])]
    private string $status = 'pending';

    #[ORM\Column(length: 100, nullable: true)]
    #[Groups(['payment:read', 'payment:write', 'order:read'])]
    private ?string $transactionId = null;

    #[ORM\Column(type: 'json', nullable: true)]
    #[Groups(['payment:read', 'payment:write'])]
    private ?array $details = null;

    #[ORM\Column(nullable: true)]
    #[Groups(['payment:read', 'order:read'])]
    private ?\DateTimeImmutable $paidAt = null;

    #[ORM\Column]
    #[Groups(['payment:read'])]
    private \DateTimeImmutable $createdAt;

    #[ORM\Column]
    #[Groups(['payment:read'])]
    private \DateTimeImmutable $updatedAt;

    public function __construct()
    {
        $this->createdAt = new \DateTimeImmutable();
        $this->updatedAt = new \DateTimeImmutable();
    }

    #[ORM\PreUpdate]
    public function updateTimestamps(): void
    {
        $this->updatedAt = new \DateTimeImmutable();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getOrder(): Order
    {
        return $this->order;
    }

    public function setOrder(Order $order): self
    {
        $this->order = $order;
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

    public function getMethod(): string
    {
        return $this->method;
    }

    public function setMethod(string $method): self
    {
        $this->method = $method;
        return $this;
    }

    public function getStatus(): string
    {
        return $this->status;
    }

    public function setStatus(string $status): self
    {
        $this->status = $status;
        
        if ($status === 'completed' && $this->paidAt === null) {
            $this->paidAt = new \DateTimeImmutable();
        }
        
        $this->updatedAt = new \DateTimeImmutable();
        return $this;
    }

    public function getTransactionId(): ?string
    {
        return $this->transactionId;
    }

    public function setTransactionId(?string $transactionId): self
    {
        $this->transactionId = $transactionId;
        return $this;
    }

    public function getDetails(): ?array
    {
        return $this->details;
    }

    public function setDetails(?array $details): self
    {
        $this->details = $details;
        return $this;
    }

    public function addDetail(string $key, $value): self
    {
        if ($this->details === null) {
            $this->details = [];
        }
        $this->details[$key] = $value;
        return $this;
    }

    public function getPaidAt(): ?\DateTimeImmutable
    {
        return $this->paidAt;
    }

    public function markAsPaid(): self
    {
        $this->status = 'completed';
        $this->paidAt = new \DateTimeImmutable();
        $this->updatedAt = new \DateTimeImmutable();
        return $this;
    }

    public function markAsFailed(): self
    {
        $this->status = 'failed';
        $this->updatedAt = new \DateTimeImmutable();
        return $this;
    }

    public function markAsRefunded(): self
    {
        $this->status = 'refunded';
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

    public function isCompleted(): bool
    {
        return $this->status === 'completed';
    }

    public function isPending(): bool
    {
        return $this->status === 'pending';
    }

    public function isFailed(): bool
    {
        return $this->status === 'failed';
    }

    public function isRefunded(): bool
    {
        return $this->status === 'refunded';
    }

    public function isPartiallyRefunded(): bool
    {
        return $this->status === 'partially_refunded';
    }

    public function isCancelled(): bool
    {
        return $this->status === 'cancelled';
    }
}