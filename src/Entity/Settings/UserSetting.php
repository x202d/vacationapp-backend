<?php

namespace App\Entity\Settings;

use App\Entity\Security\User;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity]
class UserSetting
{
    #[ORM\Id]
    #[ORM\ManyToOne(targetEntity: SettingDefinition::class)]
    #[ORM\JoinColumn(name: 'setting_key', referencedColumnName: 'setting_key', nullable: false, onDelete: 'CASCADE')]
    public SettingDefinition $definition;

    #[ORM\Id]
    #[ORM\ManyToOne(targetEntity: User::class)]
    #[ORM\JoinColumn(name: 'user_id', referencedColumnName: 'id', nullable: false, onDelete: 'CASCADE')]
    private User $user;

    #[ORM\Column(name: 'setting_value', type: 'text')]
    private string $value;

    public function __construct(User $user, SettingDefinition $definition, string $value)
    {
        $this->user = $user;
        $this->definition = $definition;
        $this->value = $value;
    }

    public function getValue(): string
    {
        return $this->value;
    }

    public function setValue(string $value): self
    {
        $this->value = $value;

        return $this;
    }

    public function getUser(): User
    {
        return $this->user;
    }

    public function setUser(User $user): void
    {
        $this->user = $user;
    }

    public function getDefinition(): SettingDefinition
    {
        return $this->definition;
    }

    public function setDefinition(SettingDefinition $definition): void
    {
        $this->definition = $definition;
    }
}
