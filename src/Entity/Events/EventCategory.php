<?php

namespace App\Entity\Events;

use DateTimeImmutable;
use Symfony\Component\Uid\Uuid;
use Doctrine\ORM\Mapping as ORM;
use App\Entity\Templates\TemplateCategory;
use Doctrine\Common\Collections\Collection;
use Doctrine\Common\Collections\ArrayCollection;
use Symfony\Component\Serializer\Attribute\Groups;

#[ORM\Entity]
#[ORM\HasLifecycleCallbacks]
class EventCategory
{
    #[ORM\Id]
    #[ORM\Column(type: 'uuid', nullable: false)]
    #[Groups('list')]
    private ?Uuid $id = null;

    #[ORM\ManyToOne(
        targetEntity: Event::class,
        inversedBy: 'categories',
    )]
    #[ORM\JoinColumn(
        name: 'event_id',
        referencedColumnName: 'id',
        nullable: false,
    )]
    private Event $event;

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

    /** @var Collection<int, EventItem> $items */
    #[ORM\OneToMany(
        targetEntity: EventItem::class,
        mappedBy: 'eventCategory',
        cascade: ['persist', 'remove'],
        orphanRemoval: true,
    )]
    #[ORM\OrderBy(['sortOrder' => 'ASC'])]
    #[Groups('list')]
    private Collection $items;

    #[ORM\ManyToOne]
    private ?TemplateCategory $sourceTemplate = null;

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

    public function getEvent(): Event
    {
        return $this->event;
    }

    public function setEvent(Event $event): self
    {
        $this->event = $event;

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
     * @return Collection<int, EventItem>
     */
    public function getItems(): Collection
    {
        return $this->items;
    }

    public function addItem(EventItem $item): self
    {
        if (!$this->items->contains($item)) {
            $this->items->add($item);
            $item->setEventCategory($this);
        }

        return $this;
    }

    public function removeItem(EventItem $item): self
    {
        $this->items->removeElement($item);

        return $this;
    }

    public function getSourceTemplate(): ?TemplateCategory
    {
        return $this->sourceTemplate;
    }

    public function setSourceTemplate(?TemplateCategory $sourceTemplate): static
    {
        $this->sourceTemplate = $sourceTemplate;

        return $this;
    }
}
