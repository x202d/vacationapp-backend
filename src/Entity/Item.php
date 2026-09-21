<?php

namespace App\Entity;

use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Serializer\Attribute\Groups;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity]
#[ORM\Table(name: 'items')]
class Item
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column(type: 'integer')]
    #[Groups(['list'])]
    private ?int $id = null;

    #[ORM\Column(type: 'string', length: 120)]
    #[Groups(['list'])]
    #[Assert\NotBlank(message: 'Item name cannot be blank.')]
    #[Assert\Length(min: 2, max: 120, minMessage: 'Item name must be at least {{ limit }} characters long.', maxMessage: 'Item name cannot be longer than {{ limit }} characters.')]
    private string $name;

    #[ORM\Column(type: 'text', nullable: true)]
    #[Groups(['list'])]
    #[Assert\Length(max: 1000, maxMessage: 'Item description cannot be longer than {{ limit }} characters.')]
    private ?string $description = null;

    #[ORM\Column(type: 'decimal', precision: 10, scale: 2)]
    #[Groups(['list'])]
    #[Assert\NotBlank(message: 'Item amount cannot be blank.')]
    #[Assert\Regex(pattern: '/^\d+(\.\d{1,2})?$/', message: 'Item amount must be a valid decimal value.')]
    private string $amount;

    #[ORM\Column(type: 'datetime_immutable')]
    #[Groups(['list'])]
    private \DateTimeImmutable $createdAt;

    #[ORM\Column(type: 'datetime_immutable', nullable: true)]
    #[Groups(['list'])]
    private ?\DateTimeImmutable $updatedAt = null;

    #[ORM\ManyToOne(targetEntity: Category::class, inversedBy: 'items')]
    #[ORM\JoinColumn(nullable: false)]
    #[Assert\NotNull(message: 'Item must belong to a category.')]
    private Category $category;

    #[ORM\Column(type: 'boolean')]
    #[Groups(['list'])]
    private bool $checked = false;

    public function __construct(string $name, string $amount, Category $category, ?string $description = null)
    {
        $this->name = $name;
        $this->description = $description;
        $this->amount = $amount;
        $this->category = $category;
        $this->createdAt = new \DateTimeImmutable();
        $this->checked = false;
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
        $this->updatedAt = new \DateTimeImmutable();

        return $this;
    }

    public function getDescription(): ?string
    {
        return $this->description;
    }

    public function setDescription(?string $description): self
    {
        $this->description = $description;
        $this->updatedAt = new \DateTimeImmutable();

        return $this;
    }

    public function getAmount(): string
    {
        return $this->amount;
    }

    public function setAmount(string $amount): self
    {
        $this->amount = $amount;
        $this->updatedAt = new \DateTimeImmutable();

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

    public function getCategory(): Category
    {
        return $this->category;
    }

    public function setCategory(Category $category): self
    {
        $this->category = $category;
        $this->updatedAt = new \DateTimeImmutable();

        return $this;
    }

    public function isChecked(): bool
    {
        return $this->checked;
    }

    public function setChecked(bool $checked): self
    {
        $this->checked = $checked;

        return $this;
    }
}
