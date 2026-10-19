<?php

namespace App\Entity\Settings;

use InvalidArgumentException;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity]
class SettingDefinition
{
    #[ORM\Id]
    #[ORM\Column(name: 'setting_key', length: 100)]
    private string $key;

    #[ORM\Column(length: 200)]
    private string $label = '';

    #[ORM\Column(type: 'text', nullable: true)]
    private ?string $description = null;

    #[ORM\Column(length: 20, enumType: SettingType::class)]
    private SettingType $type = SettingType::String;

    #[ORM\Column(name: 'default_value', type: 'text', nullable: true)]
    private ?string $defaultValue = null;

    /** @var array{min?: int, max?: int, choices?: list<string>}|null */
    #[ORM\Column(type: 'json', nullable: true)]
    private ?array $options = null;

    #[ORM\Column(name: 'sort_order')]
    private int $sortOrder = 0;

    public function getKey(): string
    {
        return $this->key;
    }

    public function getLabel(): string
    {
        return $this->label;
    }

    public function getDescription(): ?string
    {
        return $this->description;
    }

    public function getType(): SettingType
    {
        return $this->type;
    }

    public function getDefaultValue(): string
    {
        return $this->defaultValue ?? '';
    }

    /** @return array{min?: int, max?: int, choices?: list<string>}|null */
    public function getOptions(): ?array
    {
        return $this->options;
    }

    /** @throws InvalidArgumentException */
    public function normalize(mixed $input): string
    {
        return $this->type->normalize($input, $this->options ?? []);
    }

    public function setKey(string $key): void
    {
        $this->key = $key;
    }
}
