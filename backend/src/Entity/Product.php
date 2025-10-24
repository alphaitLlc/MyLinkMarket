<?php

namespace App\Entity;

use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\Get;
use ApiPlatform\Metadata\GetCollection;
use ApiPlatform\Metadata\Post;
use ApiPlatform\Metadata\Put;
use ApiPlatform\Metadata\Patch;
use ApiPlatform\Metadata\Delete;
use App\DataProvider\ProductDataProvider;
use ApiPlatform\Doctrine\Orm\Filter\SearchFilter;
use ApiPlatform\Doctrine\Orm\Filter\OrderFilter;
use ApiPlatform\Doctrine\Orm\Filter\RangeFilter;
use ApiPlatform\Metadata\ApiFilter;
use App\Repository\ProductRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Validator\Constraints as Assert;
use Symfony\Component\Serializer\Annotation\Groups;
use Symfony\Component\HttpFoundation\File\File;
use Vich\UploaderBundle\Mapping\Annotation as Vich;

#[Vich\Uploadable]
#[ORM\Entity(repositoryClass: ProductRepository::class)]
#[ORM\Table(name: 'products')]
#[ApiResource(
    operations: [
        new GetCollection(
            provider: ProductDataProvider::class,
            normalizationContext: [
                'groups' => ['product:read', 'product:list'],
                'enable_max_depth' => true
            ]
        ),
        new Get(
            normalizationContext: ['groups' => ['product:read', 'product:item']]
        ),
        new Post(
            denormalizationContext: ['groups' => ['product:write']],
            security: "is_granted('ROLE_ADMIN') or is_granted('ROLE_SUPPLIER')"
        ),
        new Put(
            denormalizationContext: ['groups' => ['product:write']],
            security: "is_granted('ROLE_ADMIN') or (is_granted('ROLE_SUPPLIER') and object.getSupplier() == user)"
        ),
        new Patch(
            denormalizationContext: ['groups' => ['product:write']],
            security: "is_granted('ROLE_ADMIN') or (is_granted('ROLE_SUPPLIER') and object.getSupplier() == user)"
        ),
        new Delete(
            security: "is_granted('ROLE_ADMIN') or (is_granted('ROLE_SUPPLIER') and object.getSupplier() == user)"
        )
    ],
    normalizationContext: ['groups' => ['product:read']],
    denormalizationContext: ['groups' => ['product:write']],
    order: ['id' => 'DESC', 'name' => 'ASC'],
    paginationEnabled: true
)]
#[ApiFilter(SearchFilter::class, properties: [
    'name' => 'partial',
    'category' => 'exact',
    'supplier.id' => 'exact',
    'location' => 'partial',
    'shippingType' => 'exact'
])]
#[ApiFilter(OrderFilter::class, properties: ['id', 'name', 'price', 'createdAt', 'rating', 'viewCount'])]
#[ApiFilter(RangeFilter::class, properties: ['price', 'stock', 'rating'])]
class Product
{
    public const STATUS_DRAFT = 'draft';
    public const STATUS_ACTIVE = 'active';
    public const STATUS_ARCHIVED = 'archived';
    public const STATUS_OUT_OF_STOCK = 'out_of_stock';

    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    #[Groups(['product:read', 'product:list', 'product:item'])]
    private ?int $id = null;

    #[ORM\Column(length: 255, unique: true)]
    #[Assert\NotBlank(message: 'Le nom du produit est obligatoire.')]
    #[Groups(['product:read', 'product:write', 'product:list', 'product:item'])]
    private ?string $name = null;

    #[ORM\Column(length: 50, unique: true)]
    #[Assert\NotBlank(message: 'La référence (SKU) est obligatoire.')]
    #[Groups(['product:read', 'product:write', 'product:list'])]
    private ?string $sku = null;

    #[ORM\Column(type: Types::DECIMAL, precision: 10, scale: 2)]
    #[Assert\NotBlank(message: 'Le prix est obligatoire.')]
    #[Assert\GreaterThan(value: 0, message: 'Le prix doit être positif.')]
    #[Groups(['product:read', 'product:write', 'product:list', 'product:item'])]
    private ?string $price = null;

    #[ORM\Column(type: Types::DECIMAL, precision: 10, scale: 2, nullable: true)]
    #[Assert\GreaterThan(value: 0, message: 'Le prix original doit être positif.')]
    #[Groups(['product:read', 'product:write', 'product:list'])]
    private ?string $originalPrice = null;

    #[ORM\Column(length: 255, nullable: true)]
    #[Groups(['product:read', 'product:write', 'product:list', 'product:item'])]
    private ?string $imageUrl = null;

    #[Vich\UploadableField(mapping: 'product_image', fileNameProperty: 'imageUrl')]
    #[Assert\File(
        maxSize: '5M',
        mimeTypes: ['image/jpeg', 'image/png', 'image/webp'],
        mimeTypesMessage: 'Veuillez uploader une image valide (JPEG, PNG ou WebP)'
    )]
    #[Groups(['product:write'])]
    private ?File $imageFile = null;

    #[ORM\Column(type: 'json', nullable: true)]
    #[Groups(['product:read', 'product:write'])]
    private ?array $images = [];

    #[ORM\ManyToOne(inversedBy: 'products')]
    #[ORM\JoinColumn(nullable: false)]
    #[Assert\NotNull(message: 'Le fournisseur est obligatoire.')]
    #[Groups(['product:read', 'product:write'])]
    private ?User $supplier = null;

    #[ORM\Column(length: 50)]
    #[Assert\NotBlank(message: 'La catégorie est obligatoire.')]
    #[Groups(['product:read', 'product:write', 'product:list'])]
    private ?string $category = null;

    #[ORM\Column(length: 20)]
    #[Assert\Choice(choices: ['expedition', 'dropShip'], message: 'Le type d\'expédition doit être expedition ou dropShip.')]
    #[Groups(['product:read', 'product:write'])]
    private ?string $shippingType = null;

    #[ORM\Column(length: 100)]
    #[Assert\NotBlank(message: 'La localisation est obligatoire.')]
    #[Groups(['product:read', 'product:write'])]
    private ?string $location = null;

    #[ORM\Column(length: 100, nullable: true)]
    #[Groups(['product:read', 'product:write', 'product:list'])]
    private ?string $brand = null;

    #[ORM\Column(length: 100, nullable: true)]
    #[Groups(['product:read', 'product:write', 'product:list'])]
    private ?string $model = null;

    #[ORM\Column(length: 50, nullable: true)]
    #[Groups(['product:read', 'product:write'])]
    private ?string $gtin = null;

    #[ORM\Column(type: Types::TEXT, nullable: true)]
    #[Groups(['product:read', 'product:write'])]
    private ?string $description = null;

    #[ORM\Column(type: Types::TEXT, nullable: true)]
    #[Groups(['product:read', 'product:write', 'product:list'])]
    private ?string $shortDescription = null;

    #[ORM\Column(type: Types::INTEGER, options: ['default' => 1])]
    #[Assert\GreaterThanOrEqual(value: 1, message: 'La quantité minimale doit être au moins 1.')]
    #[Groups(['product:read', 'product:write'])]
    private int $minOrderQuantity = 1;

    #[ORM\Column(type: Types::INTEGER)]
    #[Assert\GreaterThanOrEqual(value: 0, message: 'Le stock ne peut pas être négatif.')]
    #[Groups(['product:read', 'product:write', 'product:list'])]
    private int $stock = 0;

    #[ORM\Column(type: Types::BOOLEAN, options: ['default' => false])]
    #[Groups(['product:read', 'product:write', 'product:list'])]
    private bool $isNew = false;

    #[ORM\Column(type: Types::DATETIME_MUTABLE)]
    #[Groups(['product:read'])]
    private ?\DateTimeInterface $createdAt = null;

    #[ORM\Column(type: Types::DECIMAL, precision: 3, scale: 2, nullable: true)]
    #[Assert\Range(min: 0, max: 5, notInRangeMessage: 'La note doit être entre 0 et 5.')]
    #[Groups(['product:read', 'product:list'])]
    private ?string $rating = null;

    #[ORM\Column(type: Types::INTEGER, options: ['default' => 0])]
    #[Groups(['product:read'])]
    private int $reviewCount = 0;

    #[ORM\Column(type: Types::INTEGER, options: ['default' => 0])]
    #[Groups(['product:read'])]
    private int $viewCount = 0;

    #[ORM\Column(type: Types::JSON, nullable: true)]
    #[Groups(['product:read', 'product:write'])]
    private ?array $specifications = null;

    #[ORM\Column(length: 20, options: ['default' => self::STATUS_DRAFT])]
    #[Assert\Choice(choices: [self::STATUS_DRAFT, self::STATUS_ACTIVE, self::STATUS_ARCHIVED, self::STATUS_OUT_OF_STOCK])]
    #[Groups(['product:read', 'product:write'])]
    private string $status = self::STATUS_DRAFT;

    #[ORM\OneToMany(mappedBy: 'product', targetEntity: OrderItem::class, orphanRemoval: true)]
    private Collection $orderItems;

    #[ORM\ManyToMany(targetEntity: Category::class, inversedBy: 'products')]
    #[ORM\JoinTable(name: 'product_categories')]
    #[Groups(['product:read', 'product:write'])]
    private Collection $categories;

    #[ORM\Column(type: Types::DATETIME_MUTABLE, nullable: true)]
    private ?\DateTimeInterface $updatedAt = null;

    public function __construct()
    {
        $this->orderItems = new ArrayCollection();
        $this->categories = new ArrayCollection();
        $this->createdAt = new \DateTime();
        $this->images = [];
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getName(): ?string
    {
        return $this->name;
    }

    public function setName(string $name): self
    {
        $this->name = $name;
        return $this;
    }

    public function getSku(): ?string
    {
        return $this->sku;
    }

    public function setSku(string $sku): self
    {
        $this->sku = $sku;
        return $this;
    }

    public function getPrice(): ?string
    {
        return $this->price;
    }

    public function setPrice(string $price): self
    {
        $this->price = $price;
        return $this;
    }

    public function getOriginalPrice(): ?string
    {
        return $this->originalPrice;
    }

    public function setOriginalPrice(?string $originalPrice): self
    {
        $this->originalPrice = $originalPrice;
        return $this;
    }

    public function getImageUrl(): ?string
    {
        return $this->imageUrl;
    }

    public function setImageUrl(?string $imageUrl): self
    {
        $this->imageUrl = $imageUrl;
        return $this;
    }

    public function getImageFile(): ?File
    {
        return $this->imageFile;
    }

    public function setImageFile(?File $imageFile = null): void
    {
        $this->imageFile = $imageFile;
        if (null !== $imageFile) {
            $this->updatedAt = new \DateTime();
        }
    }

    public function getImages(): ?array
    {
        return $this->images;
    }

    public function setImages(?array $images): self
    {
        $this->images = $images;
        return $this;
    }

    public function getSupplier(): ?User
    {
        return $this->supplier;
    }

    public function setSupplier(?User $supplier): self
    {
        $this->supplier = $supplier;
        return $this;
    }

    public function getCategory(): ?string
    {
        return $this->category;
    }

    public function setCategory(string $category): self
    {
        $this->category = $category;
        return $this;
    }

    public function getShippingType(): ?string
    {
        return $this->shippingType;
    }

    public function setShippingType(string $shippingType): self
    {
        $this->shippingType = $shippingType;
        return $this;
    }

    public function getLocation(): ?string
    {
        return $this->location;
    }

    public function setLocation(string $location): self
    {
        $this->location = $location;
        return $this;
    }

    public function getBrand(): ?string
    {
        return $this->brand;
    }

    public function setBrand(?string $brand): self
    {
        $this->brand = $brand;
        return $this;
    }

    public function getModel(): ?string
    {
        return $this->model;
    }

    public function setModel(?string $model): self
    {
        $this->model = $model;
        return $this;
    }

    public function getGtin(): ?string
    {
        return $this->gtin;
    }

    public function setGtin(?string $gtin): self
    {
        $this->gtin = $gtin;
        return $this;
    }

    public function getDescription(): ?string
    {
        return $this->description;
    }

    public function setDescription(?string $description): self
    {
        $this->description = $description;
        return $this;
    }

    public function getShortDescription(): ?string
    {
        return $this->shortDescription;
    }

    public function setShortDescription(?string $shortDescription): self
    {
        $this->shortDescription = $shortDescription;
        return $this;
    }

    public function getMinOrderQuantity(): int
    {
        return $this->minOrderQuantity;
    }

    public function setMinOrderQuantity(int $minOrderQuantity): self
    {
        $this->minOrderQuantity = $minOrderQuantity;
        return $this;
    }

    public function getStock(): int
    {
        return $this->stock;
    }

    public function setStock(int $stock): self
    {
        $this->stock = $stock;
        if ($this->stock === 0) {
            $this->status = self::STATUS_OUT_OF_STOCK;
        } elseif ($this->status === self::STATUS_OUT_OF_STOCK && $this->stock > 0) {
            $this->status = self::STATUS_ACTIVE;
        }
        return $this;
    }

    public function isNew(): bool
    {
        return $this->isNew;
    }

    public function setIsNew(bool $isNew): self
    {
        $this->isNew = $isNew;
        return $this;
    }

    public function getCreatedAt(): ?\DateTimeInterface
    {
        return $this->createdAt;
    }

    public function setCreatedAt(\DateTimeInterface $createdAt): self
    {
        $this->createdAt = $createdAt;
        return $this;
    }

    public function getRating(): ?string
    {
        return $this->rating;
    }

    public function setRating(?string $rating): self
    {
        $this->rating = $rating;
        return $this;
    }

    public function getReviewCount(): int
    {
        return $this->reviewCount;
    }

    public function setReviewCount(int $reviewCount): self
    {
        $this->reviewCount = $reviewCount;
        return $this;
    }

    public function getViewCount(): int
    {
        return $this->viewCount;
    }

    public function setViewCount(int $viewCount): self
    {
        $this->viewCount = $viewCount;
        return $this;
    }

    public function incrementViewCount(): self
    {
        $this->viewCount++;
        return $this;
    }

    public function getSpecifications(): ?array
    {
        return $this->specifications;
    }

    public function setSpecifications(?array $specifications): self
    {
        $this->specifications = $specifications;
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

    public function getUpdatedAt(): ?\DateTimeInterface
    {
        return $this->updatedAt;
    }

    public function setUpdatedAt(?\DateTimeInterface $updatedAt): self
    {
        $this->updatedAt = $updatedAt;
        return $this;
    }

    public function getOrderItems(): Collection
    {
        return $this->orderItems;
    }

    public function addOrderItem(OrderItem $orderItem): self
    {
        if (!$this->orderItems->contains($orderItem)) {
            $this->orderItems->add($orderItem);
            $orderItem->setProduct($this);
        }
        return $this;
    }

    public function removeOrderItem(OrderItem $orderItem): self
    {
        if ($this->orderItems->removeElement($orderItem)) {
            if ($orderItem->getProduct() === $this) {
                $orderItem->setProduct(null);
            }
        }
        return $this;
    }

    public function getCategories(): Collection
    {
        return $this->categories;
    }

    public function addCategory(Category $category): self
    {
        if (!$this->categories->contains($category)) {
            $this->categories->add($category);
        }
        return $this;
    }

    public function removeCategory(Category $category): self
    {
        $this->categories->removeElement($category);
        return $this;
    }

    public function isActive(): bool
    {
        return $this->status === self::STATUS_ACTIVE;
    }

    public function isDraft(): bool
    {
        return $this->status === self::STATUS_DRAFT;
    }

    public function isArchived(): bool
    {
        return $this->status === self::STATUS_ARCHIVED;
    }

    public function isOutOfStock(): bool
    {
        return $this->status === self::STATUS_OUT_OF_STOCK;
    }

    #[Groups(['product:read', 'product:list'])]
    public function getDiscount(): float
    {
        if (!$this->originalPrice || !$this->price) {
            return 0;
        }
        $original = (float) $this->originalPrice;
        $current = (float) $this->price;
        return round((($original - $current) / $original) * 100, 2);
    }

    #[Groups(['product:read', 'product:list'])]
    public function isInStock(): bool
    {
        return $this->stock > 0 && $this->status === self::STATUS_ACTIVE;
    }

    public function hasMinimumQuantity(int $quantity): bool
    {
        return $quantity >= $this->minOrderQuantity;
    }
}
