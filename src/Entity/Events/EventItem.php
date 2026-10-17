<?php

namespace App\Entity\Events;

use DateTimeImmutable;
use App\Entity\Security\User;
use Symfony\Component\Uid\Uuid;
use Doctrine\ORM\Mapping as ORM;
use App\Entity\Templates\TemplateItem;
use Doctrine\Common\Collections\Collection;
use Doctrine\Common\Collections\ArrayCollection;
use Symfony\Component\Serializer\Attribute\Groups;

#[ORM\Entity]
#[ORM\HasLifecycleCallbacks]
class EventItem
{
    #[ORM\Id]
    #[ORM\Column(type: 'uuid', nullable: false)]
    #[Groups('list')]
    private ?Uuid $id = null;

    #[ORM\ManyToOne(
        targetEntity: EventCategory::class,
        inversedBy: 'items',
    )]
    #[ORM\JoinColumn(
        name: 'event_category_id',
        referencedColumnName: 'id',
        nullable: false,
    )]
    private EventCategory $eventCategory;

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

    #[ORM\Column(options: ['default' => false])]
    #[Groups('list')]
    private bool $isCompleted = false;

    #[ORM\OneToOne(
        targetEntity: EventItemStatus::class,
        mappedBy: 'eventItem',
        cascade: ['persist', 'remove'],
        orphanRemoval: true,
    )]
    #[Groups('list')]
    private ?EventItemStatus $status = null;

    #[ORM\ManyToOne]
    private ?TemplateItem $sourceTemplate = null;

    /**
     * @var Collection<int, User>
     */
    #[ORM\ManyToMany(targetEntity: User::class)]
    #[ORM\JoinTable(name: 'event_item_responsible')]
    #[ORM\OrderBy(['lastName' => 'ASC', 'firstName' => 'ASC'])]
    #[Groups('list')]
    private Collection $responsibles;

    // NEU: Konstruktor (gibt es bisher nicht)
    public function __construct()
    {
        $this->responsibles = new ArrayCollection();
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

    public function getEventCategory(): EventCategory
    {
        return $this->eventCategory;
    }

    public function setEventCategory(EventCategory $eventCategory): self
    {
        $this->eventCategory = $eventCategory;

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

    public function getStatus(): ?EventItemStatus
    {
        return $this->status;
    }

    public function setStatus(?EventItemStatus $status): self
    {
        $this->status = $status;

        $status?->setEventItem($this);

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

    public function getSourceTemplate(): ?TemplateItem
    {
        return $this->sourceTemplate;
    }

    public function setSourceTemplate(?TemplateItem $sourceTemplate): static
    {
        $this->sourceTemplate = $sourceTemplate;

        return $this;
    }

    public function isCompleted(): bool
    {
        return $this->isCompleted;
    }

    public function setIsCompleted(bool $isCompleted): self
    {
        $this->isCompleted = $isCompleted;

        return $this;
    }

    /**
     * @return Collection<int, User>
     */
    public function getResponsibles(): Collection
    {
        return $this->responsibles;
    }

    public function addResponsible(User $user): self
    {
        if (!$this->responsibles->contains($user)) {
            $this->responsibles->add($user);
        }

        return $this;
    }

    public function removeResponsible(User $user): self
    {
        $this->responsibles->removeElement($user);

        return $this;
    }
}
