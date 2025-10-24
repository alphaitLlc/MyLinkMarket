<?php

namespace App\Entity;

use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\Get;
use ApiPlatform\Metadata\Post;
use ApiPlatform\Metadata\Put;
use ApiPlatform\Metadata\Patch;
use ApiPlatform\Metadata\Delete;
use ApiPlatform\Metadata\GetCollection;
use App\Repository\FunnelRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Validator\Constraints as Assert;
use Symfony\Component\Serializer\Annotation\Groups;

#[ORM\Entity(repositoryClass: FunnelRepository::class)]
#[ApiResource(
    operations: [
        new Get(),
        new Put(security: 'is_granted("ROLE_ADMIN")'),
        new Patch(security: 'is_granted("ROLE_ADMIN")'),
        new Delete(security: 'is_granted("ROLE_ADMIN")'),
        new GetCollection(),
        new Post(security: 'is_granted("ROLE_ADMIN")'),
    ],
    normalizationContext: ['groups' => ['funnel:read']],
    denormalizationContext: ['groups' => ['funnel:write']],
    security: 'is_granted("ROLE_USER")'
)]
class Funnel
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    #[Groups(['funnel:read'])]
    private ?int $id = null;

    #[ORM\Column(length: 255)]
    #[Assert\NotBlank]
    #[Assert\Length(max: 255)]
    #[Groups(['funnel:read', 'funnel:write'])]
    private string $name;

    #[ORM\Column(length: 255, unique: true)]
    #[Assert\NotBlank]
    #[Assert\Length(max: 255)]
    #[Groups(['funnel:read', 'funnel:write'])]
    private string $slug;

    #[ORM\Column(length: 20)]
    #[Assert\Choice(['draft', 'published', 'archived'])]
    #[Groups(['funnel:read', 'funnel:write'])]
    private string $status = 'draft';

    #[ORM\Column]
    #[Groups(['funnel:read', 'funnel:write'])]
    private bool $isPublic = false;

    #[ORM\OneToMany(mappedBy: 'funnel', targetEntity: FunnelPage::class, cascade: ['persist', 'remove'], orphanRemoval: true)]
    #[Groups(['funnel:read'])]
    private Collection $pages;

    #[ORM\Column]
    #[Groups(['funnel:read'])]
    private int $views = 0;

    #[ORM\Column]
    #[Groups(['funnel:read'])]
    private int $conversions = 0;

    #[ORM\Column]
    #[Groups(['funnel:read'])]
    private float $revenue = 0;

    #[ORM\Column]
    #[Groups(['funnel:read'])]
    private \DateTimeImmutable $createdAt;

    #[ORM\Column]
    #[Groups(['funnel:read'])]
    private \DateTimeImmutable $updatedAt;

    public function __construct()
    {
        $this->pages = new ArrayCollection();
        $this->createdAt = new \DateTimeImmutable();
        $this->updatedAt = new \DateTimeImmutable();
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
        return $this;
    }

    public function getSlug(): string
    {
        return $this->slug;
    }

    public function setSlug(string $slug): self
    {
        $this->slug = $slug;
        return $this;
    }

    public function getStatus(): string
    {
        return $this->status;
    }

    public function setStatus(string $status): self
    {
        $this->status = $status;
        return $this;
    }

    public function isPublic(): bool
    {
        return $this->isPublic;
    }

    public function setIsPublic(bool $isPublic): self
    {
        $this->isPublic = $isPublic;
        return $this;
    }

    /**
     * @return Collection<int, FunnelPage>
     */
    public function getPages(): Collection
    {
        return $this->pages;
    }

    public function addPage(FunnelPage $page): self
    {
        if (!$this->pages->contains($page)) {
            $this->pages->add($page);
            $page->setFunnel($this);
        }

        return $this;
    }

    public function removePage(FunnelPage $page): self
    {
        if ($this->pages->removeElement($page)) {
            if ($page->getFunnel() === $this) {
                $page->setFunnel(null);
            }
        }

        return $this;
    }

    public function getViews(): int
    {
        return $this->views;
    }

    public function setViews(int $views): self
    {
        $this->views = $views;
        return $this;
    }

    public function incrementViews(): self
    {
        $this->views++;
        return $this;
    }

    public function getConversions(): int
    {
        return $this->conversions;
    }

    public function setConversions(int $conversions): self
    {
        $this->conversions = $conversions;
        return $this;
    }

    public function incrementConversions(): self
    {
        $this->conversions++;
        return $this;
    }

    public function getRevenue(): float
    {
        return $this->revenue;
    }

    public function setRevenue(float $revenue): self
    {
        $this->revenue = $revenue;
        return $this;
    }

    public function addRevenue(float $amount): self
    {
        $this->revenue += $amount;
        return $this;
    }

    #[Groups(['funnel:read'])]
    public function getConversionRate(): float
    {
        return $this->views > 0 ? ($this->conversions / $this->views) * 100 : 0;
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

    public function getUpdatedAt(): \DateTimeImmutable
    {
        return $this->updatedAt;
    }

    public function setUpdatedAt(\DateTimeImmutable $updatedAt): self
    {
        $this->updatedAt = $updatedAt;
        return $this;
    }

    public function __toString(): string
    {
        return $this->name;
    }
}