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
use ApiPlatform\Doctrine\Orm\Filter\BooleanFilter;
use ApiPlatform\Doctrine\Orm\Filter\RangeFilter;
use ApiPlatform\Doctrine\Orm\Filter\OrderFilter;
use ApiPlatform\Metadata\ApiFilter;
use App\Repository\ShippingMethodRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Serializer\Annotation\Groups;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity(repositoryClass: ShippingMethodRepository::class)]
#[ApiResource(
    operations: [
        new GetCollection(
            normalizationContext: ['groups' => ['shipping_method:read:collection']],
            security: "is_granted('ROLE_ADMIN') or is_granted('ROLE_USER')"
        ),
        new Get(
            normalizationContext: ['groups' => ['shipping_method:read']],
            security: "is_granted('ROLE_ADMIN') or is_granted('ROLE_USER')"
        ),
        new Post(
            denormalizationContext: ['groups' => ['shipping_method:write']],
            normalizationContext: ['groups' => ['shipping_method:read']],
            security: "is_granted('ROLE_ADMIN')"
        ),
        new Put(
            denormalizationContext: ['groups' => ['shipping_method:update']],
            normalizationContext: ['groups' => ['shipping_method:read']],
            security: "is_granted('ROLE_ADMIN')"
        ),
        new Patch(
            denormalizationContext: ['groups' => ['shipping_method:update']],
            normalizationContext: ['groups' => ['shipping_method:read']],
            security: "is_granted('ROLE_ADMIN')"
        ),
        new Delete(
            security: "is_granted('ROLE_ADMIN')"
        )
    ],
    normalizationContext: ['groups' => ['shipping_method:read']],
    denormalizationContext: ['groups' => ['shipping_method:write']]
)]
#[ApiFilter(SearchFilter::class, properties: [
    'name' => 'partial',
    'description' => 'partial',
    'estimatedDelivery' => 'partial',
    'countries' => 'exact'
])]
#[ApiFilter(BooleanFilter::class, properties: ['isActive', 'isDefault'])]
#[ApiFilter(RangeFilter::class, properties: ['price', 'position'])]
#[ApiFilter(OrderFilter::class, properties: ['position', 'price', 'name', 'createdAt'])]
class ShippingMethod
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    #[Groups(['shipping_method:read', 'shipping_method:read:collection', 'order:read'])]
    private ?int $id = null;

    #[ORM\Column(length: 100)]
    #[Assert\NotBlank(groups: ['shipping_method:write'])]
    #[Assert\Length(max: 100, groups: ['shipping_method:write', 'shipping_method:update'])]
    #[Groups(['shipping_method:read', 'shipping_method:read:collection', 'shipping_method:write', 'shipping_method:update', 'order:read'])]
    private string $name;

    #[ORM\Column(type: 'text', nullable: true)]
    #[Assert\Length(max: 500, groups: ['shipping_method:write', 'shipping_method:update'])]
    #[Groups(['shipping_method:read', 'shipping_method:write', 'shipping_method:update'])]
    private ?string $description = null;

    #[ORM\Column(type: 'decimal', precision: 10, scale: 2)]
    #[Assert\NotBlank(groups: ['shipping_method:write'])]
    #[Assert\PositiveOrZero(groups: ['shipping_method:write', 'shipping_method:update'])]
    #[Groups(['shipping_method:read', 'shipping_method:read:collection', 'shipping_method:write', 'shipping_method:update', 'order:read'])]
    private string $price = '0.00';

    #[ORM\Column(length: 50)]
    #[Assert\NotBlank(groups: ['shipping_method:write'])]
    #[Assert\Length(max: 50, groups: ['shipping_method:write', 'shipping_method:update'])]
    #[Groups(['shipping_method:read', 'shipping_method:write', 'shipping_method:update'])]
    private string $estimatedDelivery = '3-5 business days';

    #[ORM\Column(type: 'boolean')]
    #[Groups(['shipping_method:read', 'shipping_method:read:collection', 'shipping_method:write', 'shipping_method:update'])]
    private bool $isActive = true;

    #[ORM\Column(type: 'boolean')]
    #[Groups(['shipping_method:read', 'shipping_method:write', 'shipping_method:update'])]
    private bool $isDefault = false;

    #[ORM\Column(type: 'json')]
    #[Assert\All([
        new Assert\NotBlank(),
        new Assert\Length(min: 2, max: 2)
    ], groups: ['shipping_method:write', 'shipping_method:update'])]
    #[Groups(['shipping_method:read', 'shipping_method:write', 'shipping_method:update'])]
    private array $countries = [];

    #[ORM\Column(type: 'integer', options: ['default' => 0])]
    #[Assert\PositiveOrZero(groups: ['shipping_method:write', 'shipping_method:update'])]
    #[Groups(['shipping_method:read', 'shipping_method:write', 'shipping_method:update'])]
    private int $position = 0;

    #[ORM\Column]
    #[Groups(['shipping_method:read'])]
    private \DateTimeImmutable $createdAt;

    #[ORM\Column]
    #[Groups(['shipping_method:read'])]
    private \DateTimeImmutable $updatedAt;

    #[ORM\OneToMany(mappedBy: 'shippingMethod', targetEntity: Order::class)]
    private Collection $orders;

    public function __construct()
    {
        $this->createdAt = new \DateTimeImmutable();
        $this->updatedAt = new \DateTimeImmutable();
        $this->orders = new ArrayCollection();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getName(): string
    {
        return $this->name;
    }

    public function setName(string $name): self
    {
        $this->name = $name;
        $this->updatedAt = new \DateTimeImmutable();
        return $this;
    }

    public function getDescription(): ?string
    {
        return $this->description;
    }

    public function setDescription(?string $description): self
    {
        $this->description = $description;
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

    public function getEstimatedDelivery(): string
    {
        return $this->estimatedDelivery;
    }

    public function setEstimatedDelivery(string $estimatedDelivery): self
    {
        $this->estimatedDelivery = $estimatedDelivery;
        $this->updatedAt = new \DateTimeImmutable();
        return $this;
    }

    public function isActive(): bool
    {
        return $this->isActive;
    }

    public function setIsActive(bool $isActive): self
    {
        $this->isActive = $isActive;
        $this->updatedAt = new \DateTimeImmutable();
        return $this;
    }

    public function isDefault(): bool
    {
        return $this->isDefault;
    }

    public function setIsDefault(bool $isDefault): self
    {
        $this->isDefault = $isDefault;
        $this->updatedAt = new \DateTimeImmutable();
        return $this;
    }

    public function getCountries(): array
    {
        return $this->countries;
    }

    public function setCountries(array $countries): self
    {
        $this->countries = $countries;
        $this->updatedAt = new \DateTimeImmutable();
        return $this;
    }

    public function addCountry(string $countryCode): self
    {
        if (!in_array($countryCode, $this->countries, true)) {
            $this->countries[] = $countryCode;
            $this->updatedAt = new \DateTimeImmutable();
        }
        return $this;
    }

    public function removeCountry(string $countryCode): self
    {
        $key = array_search($countryCode, $this->countries, true);
        if ($key !== false) {
            unset($this->countries[$key]);
            $this->countries = array_values($this->countries);
            $this->updatedAt = new \DateTimeImmutable();
        }
        return $this;
    }

    public function isAvailableInCountry(string $countryCode): bool
    {
        return empty($this->countries) || in_array($countryCode, $this->countries, true);
    }

    public function getPosition(): int
    {
        return $this->position;
    }

    public function setPosition(int $position): self
    {
        $this->position = $position;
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

    /**
     * @return Collection|Order[]
     */
    public function getOrders(): Collection
    {
        return $this->orders;
    }

    public function addOrder(Order $order): self
    {
        if (!$this->orders->contains($order)) {
            $this->orders[] = $order;
            $order->setShippingMethod($this);
        }

        return $this;
    }

    public function removeOrder(Order $order): self
    {
        if ($this->orders->removeElement($order)) {
            if ($order->getShippingMethod() === $this) {
                $order->setShippingMethod(null);
            }
        }

        return $this;
    }

    #[Groups(['shipping_method:read', 'shipping_method:read:collection'])]
    public function getFormattedPrice(): string
    {
        return number_format((float) $this->price, 2, ',', ' ') . ' €';
    }

    #[Groups(['shipping_method:read', 'shipping_method:read:collection'])]
    public function getCountriesList(): string
    {
        if (empty($this->countries)) {
            return 'Tous les pays';
        }

        return implode(', ', $this->countries);
    }

    #[Groups(['shipping_method:read', 'shipping_method:read:collection'])]
    public function getAvailableCountriesCount(): int
    {
        return count($this->countries);
    }

    #[Groups(['shipping_method:read', 'shipping_method:read:collection'])]
    public function getOrdersCount(): int
    {
        return $this->orders->count();
    }

    #[Groups(['shipping_method:read', 'shipping_method:read:collection'])]
    public function isFree(): bool
    {
        return (float) $this->price === 0.0;
    }

    #[Groups(['shipping_method:read', 'shipping_method:read:collection'])]
    public function getDeliveryTimeRange(): array
    {
        preg_match('/(\d+)-(\d+)/', $this->estimatedDelivery, $matches);
        
        if (count($matches) === 3) {
            return [
                'min' => (int) $matches[1],
                'max' => (int) $matches[2]
            ];
        }

        return ['min' => 3, 'max' => 5];
    }

    #[Groups(['shipping_method:read'])]
    public function getTotalRevenue(): string
    {
        $total = '0.00';
        foreach ($this->orders as $order) {
            if ($order->isPaid()) {
                $total = bcadd($total, $this->price, 2);
            }
        }
        return $total;
    }

    public function __toString(): string
    {
        return $this->name . ' - ' . $this->getFormattedPrice();
    }
}