<?php

namespace App\Entity;

use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\Get;
use ApiPlatform\Metadata\Post;
use ApiPlatform\Metadata\Put;
use ApiPlatform\Metadata\Patch;
use ApiPlatform\Metadata\Delete;
use ApiPlatform\Metadata\GetCollection;
use App\Repository\FunnelPageRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Validator\Constraints as Assert;
use Symfony\Component\Serializer\Annotation\Groups;

#[ORM\Entity(repositoryClass: FunnelPageRepository::class)]
#[ApiResource(
    operations: [
        new Get(),
        new Put(security: 'is_granted("ROLE_ADMIN")'),
        new Patch(security: 'is_granted("ROLE_ADMIN")'),
        new Delete(security: 'is_granted("ROLE_ADMIN")'),
        new GetCollection(),
        new Post(security: 'is_granted("ROLE_ADMIN")'),
    ],
    normalizationContext: ['groups' => ['funnel_page:read']],
    denormalizationContext: ['groups' => ['funnel_page:write']],
    security: 'is_granted("ROLE_USER")'
)]
class FunnelPage
{ 
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    #[Groups(['funnel_page:read'])]
    private ?int $id = null;

    #[ORM\ManyToOne(targetEntity: Funnel::class, inversedBy: 'pages')]
    #[ORM\JoinColumn(nullable: false)]
    #[Assert\NotNull]
    #[Groups(['funnel_page:read', 'funnel_page:write'])]
    private Funnel $funnel;

    #[ORM\Column(length: 255)]
    #[Assert\NotBlank]
    #[Assert\Length(max: 255)]
    #[Groups(['funnel_page:read', 'funnel_page:write'])]
    private string $title;

    #[ORM\Column(length: 255)]
    #[Assert\NotBlank]
    #[Assert\Length(max: 255)]
    #[Groups(['funnel_page:read', 'funnel_page:write'])]
    private string $slug;

    #[ORM\Column(type: Types::JSON)]
    #[Groups(['funnel_page:read', 'funnel_page:write'])]
    private array $content = [];

    #[ORM\Column(type: Types::JSON)]
    #[Groups(['funnel_page:read', 'funnel_page:write'])]
    private array $seo = [
        'title' => '',
        'description' => '',
        'image' => ''
    ];

    #[ORM\Column(type: 'integer')]
    #[Assert\PositiveOrZero]
    #[Groups(['funnel_page:read', 'funnel_page:write'])]
    private int $order = 0;

    #[ORM\Column(type: 'boolean')]
    #[Groups(['funnel_page:read', 'funnel_page:write'])]
    private bool $isActive = true;

    #[ORM\Column]
    #[Groups(['funnel_page:read'])]
    private \DateTimeImmutable $createdAt;

    #[ORM\Column]
    #[Groups(['funnel_page:read'])]
    private \DateTimeImmutable $updatedAt;

    public function __construct()
    {
        $this->createdAt = new \DateTimeImmutable();
        $this->updatedAt = new \DateTimeImmutable();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getFunnel(): Funnel
    {
        return $this->funnel;
    }

    public function setFunnel(Funnel $funnel): self
    {
        $this->funnel = $funnel;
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

    public function getSlug(): string
    {
        return $this->slug;
    }

    public function setSlug(string $slug): self
    {
        $this->slug = $slug;
        return $this;
    }

    public function getContent(): array
    {
        return $this->content;
    }

    public function setContent(array $content): self
    {
        $this->content = $content;
        return $this;
    }

    public function getSeo(): array
    {
        return $this->seo;
    }

    public function setSeo(array $seo): self
    {
        $this->seo = array_merge($this->seo, $seo);
        return $this;
    }

    public function getOrder(): int
    {
        return $this->order;
    }

    public function setOrder(int $order): self
    {
        $this->order = $order;
        return $this;
    }

    public function isActive(): bool
    {
        return $this->isActive;
    }

    public function setIsActive(bool $isActive): self
    {
        $this->isActive = $isActive;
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
        return $this->title;
    }
}