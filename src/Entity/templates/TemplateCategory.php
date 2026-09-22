<?php

namespace App\Entity\templates;

use DateTimeImmutable;
use Symfony\Component\Uid\Uuid;
use Doctrine\ORM\Mapping as ORM;
use Doctrine\Common\Collections\Collection;
use Doctrine\Common\Collections\ArrayCollection;
use Symfony\Component\Serializer\Attribute\Groups;

#[ORM\Entity]
#[ORM\HasLifecycleCallbacks]
class TemplateCategory
{
    #[ORM\Id]
    #[ORM\Column(type: 'uuid', nullable: false)]
    #[Groups('list')]
    private ?Uuid $id = null;

    #[ORM\ManyToOne(
        targetEntity: TemplateTourType::class,
        inversedBy: 'templateCategories',
    )]
    #[ORM\JoinColumn(
        name: 'template_tour_type_id',
        referencedColumnName: 'id',
        nullable: true,
    )]
    private ?TemplateTourType $templateTourType;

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
    private DateTimeImmutable $createdAt;

    #[ORM\Column(name: 'updated_at', type: 'datetime_immutable', nullable: true)]
    #[Groups('list')]
    private ?DateTimeImmutable $updatedAt = null;

    #[ORM\ManyToMany(
        targetEntity: TemplateItem::class,
        inversedBy: 'categories',
    )]
    #[ORM\JoinTable(name: 'template_category_item')]
    #[Groups(['list'])]
    /** @var Collection<int, TemplateItem> */
    private Collection $items;

    public function __construct()
    {
        $this->items = new ArrayCollection();
    }

    #[ORM\PrePersist]
    public function prePersist(): void
    {
        $this->id ??= Uuid::v7();
        $this->createdAt = new DateTimeImmutable();
    }

    #[ORM\PreUpdate]
    public function preUpdate(): void
    {
        $this->updatedAt = new DateTimeImmutable();
    }

    public function getId(): ?Uuid
    {
        return $this->id;
    }

    public function getTemplateTourType(): TemplateTourType
    {
        return $this->templateTourType;
    }

    public function setTemplateTourType(?TemplateTourType $templateTourType): self
    {
        $this->templateTourType = $templateTourType;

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

    public function getCreatedAt(): DateTimeImmutable
    {
        return $this->createdAt;
    }

    public function getUpdatedAt(): ?DateTimeImmutable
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

            if (!$item->getCategories()->contains($this)) {
                $item->addCategory($this);
            }
        }

        return $this;
    }

    public function removeItem(TemplateItem $item): self
    {
        if ($this->items->removeElement($item)) {
            if ($item->getCategories()->contains($this)) {
                $item->removeCategory($this);
            }
        }

        return $this;
    }

    #[Groups('list')]
    public function getItemsCount(): int
    {
        return $this->items->count();
    }
}
