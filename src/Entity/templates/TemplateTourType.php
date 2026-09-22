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
class TemplateTourType
{
    #[ORM\Id]
    #[ORM\Column(type: 'uuid', nullable: false)]
    #[Groups('list')]
    private ?Uuid $id = null;

    #[ORM\Column(type: 'string', length: 120)]
    #[Groups('list')]
    private string $name;

    #[ORM\Column(type: 'text', nullable: true)]
    #[Groups('list')]
    private ?string $description = null;

    #[ORM\Column(name: 'is_active', type: 'boolean')]
    #[Groups('list')]
    private bool $isActive = true;

    #[ORM\Column(name: 'created_at', type: 'datetime_immutable')]
    #[Groups('list')]
    private DateTimeImmutable $createdAt;

    #[ORM\Column(name: 'updated_at', type: 'datetime_immutable', nullable: true)]
    #[Groups('list')]
    private ?DateTimeImmutable $updatedAt = null;

    #[ORM\ManyToMany(
        targetEntity: TemplateCategory::class,
        mappedBy: 'templateTourTypes',
    )]
    #[Groups(['details'])]
    /** @var Collection<int, TemplateCategory> */
    private Collection $templateCategories;

    public function __construct()
    {
        $this->templateCategories = new ArrayCollection();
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

    public function isActive(): bool
    {
        return $this->isActive;
    }

    public function setIsActive(bool $isActive): self
    {
        $this->isActive = $isActive;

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
     * @return Collection<int, TemplateCategory>
     */
    public function getTemplateCategories(): Collection
    {
        return $this->templateCategories;
    }

    public function addTemplateCategory(TemplateCategory $templateCategory): self
    {
        if (!$this->templateCategories->contains($templateCategory)) {
            $this->templateCategories->add($templateCategory);

            if (!$templateCategory->getTemplateTourTypes()->contains($this)) {
                $templateCategory->addTemplateTourType($this);
            }
        }

        return $this;
    }

    public function removeTemplateCategory(TemplateCategory $templateCategory): self
    {
        if ($this->templateCategories->removeElement($templateCategory)) {
            if ($templateCategory->getTemplateTourTypes()->contains($this)) {
                $templateCategory->removeTemplateTourType($this);
            }
        }

        return $this;
    }

    #[Groups('list')]
    public function getCategoriesCount(): int
    {
        return $this->templateCategories->count();
    }
}
