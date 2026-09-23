<?php

namespace App\Entity\Templates;

use DateTimeImmutable;
use Symfony\Component\Uid\Uuid;
use App\Entity\Events\EventItem;
use Doctrine\ORM\Mapping as ORM;
use App\Entity\Events\EventCategory;
use App\Entity\Events\EventItemStatus;
use Doctrine\Common\Collections\Collection;
use Doctrine\Common\Collections\ArrayCollection;
use Symfony\Component\Serializer\Attribute\Groups;

#[ORM\Entity]
#[ORM\HasLifecycleCallbacks]
class TemplateItem
{
    #[ORM\Id]
    #[ORM\Column(type: 'uuid', nullable: false)]
    #[Groups('list')]
    private ?Uuid $id = null;

    #[ORM\ManyToMany(
        targetEntity: TemplateCategory::class,
        mappedBy: 'items',
    )]
    #[Groups(['details'])]
    /** @var Collection<int, TemplateCategory>|ArrayCollection<int, TemplateCategory> $categories */
    private Collection $categories;

    #[ORM\Column(name: 'item_type', type: 'string', length: 40)]
    #[Groups('list')]
    private string $itemType = 'todo';

    #[ORM\Column(type: 'string', length: 200)]
    #[Groups('list')]
    private string $title;

    #[ORM\Column(type: 'text', nullable: true)]
    #[Groups('list')]
    private ?string $details = null;

    #[ORM\Column(name: 'sort_order', type: 'integer')]
    #[Groups('list')]
    private int $sortOrder = 0;

    #[ORM\Column(name: 'is_required', type: 'boolean')]
    #[Groups('list')]
    private bool $isRequired = false;

    #[ORM\Column(name: 'created_at', type: 'datetime_immutable')]
    #[Groups('list')]
    private DateTimeImmutable $createdAt;

    #[ORM\Column(name: 'updated_at', type: 'datetime_immutable', nullable: true)]
    #[Groups('list')]
    private ?DateTimeImmutable $updatedAt = null;

    public function __construct()
    {
        $this->categories = new ArrayCollection();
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

    /**
     * @return Collection<int, TemplateCategory>
     */
    public function getCategories(): Collection
    {
        return $this->categories;
    }

    public function addCategory(TemplateCategory $category): self
    {
        if (!$this->categories->contains($category)) {
            $this->categories->add($category);

            if (!$category->getItems()->contains($this)) {
                $category->addItem($this);
            }
        }

        return $this;
    }

    public function removeCategory(TemplateCategory $category): self
    {
        if ($this->categories->removeElement($category)) {
            if ($category->getItems()->contains($this)) {
                $category->removeItem($this);
            }
        }

        return $this;
    }

    public function getItemType(): string
    {
        return $this->itemType;
    }

    public function setItemType(string $itemType): self
    {
        $this->itemType = $itemType;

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

    public function getDetails(): ?string
    {
        return $this->details;
    }

    public function setDetails(?string $details): self
    {
        $this->details = $details;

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

    public function isRequired(): bool
    {
        return $this->isRequired;
    }

    public function setIsRequired(bool $isRequired): self
    {
        $this->isRequired = $isRequired;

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

    public function createEventItem(EventCategory $eventCategory): EventItem
    {
        $item = new EventItem();
        /*
         * addItem calls setEventCategory($eventCategory);
         */
        $eventCategory->addItem($item);
        $item->setSourceTemplate($this);
        // data
        $status = new EventItemStatus();
        $item->setStatus($status);
        $item->setItemType('todo');
        $item->setTitle($this->title);
        $item->setDetails($this->details);
        $item->setSortOrder($this->sortOrder);
        $item->setIsRequired($this->isRequired);

        return $item;
    }
}
