<?php

namespace App\Entity;

use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Serializer\Attribute\Groups;
use Symfony\Component\Uid\Uuid;

#[ORM\Entity]
#[ORM\HasLifecycleCallbacks]
class TemplateCategory
{
    #[ORM\Id]
    #[ORM\Column(type: 'uuid', nullable: false)]
    #[Groups('list')]
    private ?Uuid $id = null;

    #[ORM\ManyToOne(
        targetEntity: TourType::class,
        inversedBy: 'templateCategories',
    )]
    #[ORM\JoinColumn(
        name: 'tour_type_id',
        referencedColumnName: 'id',
        nullable: false,
    )]
    private TourType $tourType;

    #[ORM\Column(type: 'string', length: 160)]
    #[Groups('list')]
    private string $name;

    #[ORM\Column(type: 'text', nullable: true)]
    #[Groups('list')]
    private ?string $description = null;

    #[ORM\Column(name: 'sort_order', type: 'integer')]
    #[Groups('list')]
    private int $sortOrder = 0;

    #[ORM\Column(name: 'created_at', type: 'datetime_immutable')]
    #[Groups('list')]
    private \DateTimeImmutable $createdAt;

    #[ORM\Column(name: 'updated_at', type: 'datetime_immutable', nullable: true)]
    #[Groups('list')]
    private ?\DateTimeImmutable $updatedAt = null;

    #[ORM\OneToMany(
        targetEntity: TemplateItem::class,
        mappedBy: 'category',
        cascade: ['persist', 'remove'],
        orphanRemoval: true,
    )]
    #[Groups('details')]
    private Collection $items;

    public function __construct()
    {
        $this->items = new ArrayCollection();
    }

    #[ORM\PrePersist]
    public function prePersist(): void
    {
        $this->id ??= Uuid::v7();
        $this->createdAt = new \DateTimeImmutable();
    }

    #[ORM\PreUpdate]
    public function preUpdate(): void
    {
        $this->updatedAt = new \DateTimeImmutable();
    }

    public function getId(): ?Uuid
    {
        return $this->id;
    }

    public function getTourType(): TourType
    {
        return $this->tourType;
    }

    public function setTourType(TourType $tourType): self
    {
        $this->tourType = $tourType;

        return $this;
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

    public function getDescription(): ?string
    {
        return $this->description;
    }

    public function setDescription(?string $description): self
    {
        $this->description = $description;

        return $this;
    }

    public function getSortOrder(): int
    {
        return $this->sortOrder;
    }

    public function setSortOrder(int $sortOrder): self
    {
        $this->sortOrder = $sortOrder;

        return $this;
    }

    public function getCreatedAt(): \DateTimeImmutable
    {
        return $this->createdAt;
    }

    public function getUpdatedAt(): ?\DateTimeImmutable
    {
        return $this->updatedAt;
    }

    /**
     * @return Collection<int, TemplateItem>
     */
    public function getItems(): Collection
    {
        return $this->items;
    }

    public function addItem(TemplateItem $item): self
    {
        if (!$this->items->contains($item)) {
            $this->items->add($item);
            $item->setCategory($this);
        }

        return $this;
    }

    public function removeItem(TemplateItem $item): self
    {
        $this->items->removeElement($item);

        return $this;
    }
}
