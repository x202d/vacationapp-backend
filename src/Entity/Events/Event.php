<?php

namespace App\Entity\Events;

use DateTimeImmutable;
use App\Entity\Security\User;
use Symfony\Component\Uid\Uuid;
use Doctrine\ORM\Mapping as ORM;
use App\Entity\Templates\TemplateTourType;
use Doctrine\Common\Collections\Collection;
use Doctrine\Common\Collections\ArrayCollection;
use Symfony\Component\Serializer\Attribute\Groups;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity]
#[ORM\HasLifecycleCallbacks]
class Event
{
    #[ORM\Id]
    #[ORM\Column(type: 'uuid', nullable: false)]
    #[Groups('list')]
    private ?Uuid $id = null;

    #[ORM\Column(name: 'event_name', type: 'string', length: 200)]
    #[Groups('list')]
    #[Assert\NotBlank(message: 'Der Event-Name darf nicht leer sein.')]
    #[Assert\Length(min: 1, max: 200, minMessage: 'Der Event-Name muss größer als {{ minLength }} Zeichen sein.', maxMessage: 'Der Event-Name darf nicht länger als {{ maxLength }} Zeichen sein.')]
    private string $eventName;

    #[ORM\Column(name: 'start_date', type: 'datetime_immutable')]
    #[Groups('list')]
    private DateTimeImmutable $startDate;

    #[Assert\GreaterThanOrEqual(
        propertyPath: 'startDate',
        message: 'Das Enddatum darf nicht vor dem Startdatum liegen.',
    )]
    #[ORM\Column(name: 'end_date', type: 'datetime_immutable', nullable: true)]
    #[Groups('list')]
    private ?DateTimeImmutable $endDate = null;

    #[ORM\Column(type: 'string', length: 200, nullable: true)]
    #[Groups('list')]
    private ?string $location = null;

    #[ORM\Column(type: 'text', nullable: true)]
    #[Groups('list')]
    private ?string $notes = null;

    #[ORM\Column(name: 'created_at', type: 'datetime_immutable')]
    #[Groups('list')]
    private DateTimeImmutable $createdAt;

    #[ORM\Column(name: 'updated_at', type: 'datetime_immutable', nullable: true)]
    #[Groups('list')]
    private ?DateTimeImmutable $updatedAt = null;

    /**
     * @var Collection<int, EventCategory>
     */
    #[ORM\OneToMany(
        targetEntity: EventCategory::class,
        mappedBy: 'event',
        cascade: ['persist', 'remove'],
        orphanRemoval: true,
    )]
    #[Groups('list')]
    private Collection $categories;

    #[ORM\ManyToOne(inversedBy: 'events')]
    #[ORM\JoinColumn(nullable: false)]
    private User $user;

    #[ORM\ManyToOne(inversedBy: 'events')]
    private ?TemplateTourType $sourceTemplate = null;

    public function __construct()
    {
        $this->startDate = new DateTimeImmutable();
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

    public function getEventName(): string
    {
        return $this->eventName;
    }

    public function setEventName(string $eventName): self
    {
        $this->eventName = $eventName;

        return $this;
    }

    public function getStartDate(): DateTimeImmutable
    {
        return $this->startDate;
    }

    public function setStartDate(DateTimeImmutable $startDate): self
    {
        $this->startDate = $startDate;

        return $this;
    }

    public function getEndDate(): ?DateTimeImmutable
    {
        return $this->endDate;
    }

    public function setEndDate(?DateTimeImmutable $endDate): self
    {
        $this->endDate = $endDate;

        return $this;
    }

    public function getLocation(): ?string
    {
        return $this->location;
    }

    public function setLocation(?string $location): self
    {
        $this->location = $location;

        return $this;
    }

    public function getNotes(): ?string
    {
        return $this->notes;
    }

    public function setNotes(?string $notes): self
    {
        $this->notes = $notes;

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
     * @return Collection<int, EventCategory>
     */
    public function getCategories(): Collection
    {
        return $this->categories;
    }

    public function addCategory(EventCategory $category): self
    {
        if (!$this->categories->contains($category)) {
            $this->categories->add($category);
            $category->setEvent($this);
        }

        return $this;
    }

    public function removeCategory(EventCategory $category): self
    {
        $this->categories->removeElement($category);

        return $this;
    }

    public function getSourceTemplate(): ?TemplateTourType
    {
        return $this->sourceTemplate;
    }

    public function setSourceTemplate(?TemplateTourType $sourceTemplate): static
    {
        $this->sourceTemplate = $sourceTemplate;

        return $this;
    }

    public function getUser(): User
    {
        return $this->user;
    }

    public function setUser(User $user): self
    {
        $this->user = $user;

        return $this;
    }
}
