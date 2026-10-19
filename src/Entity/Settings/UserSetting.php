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
    public SettingDefinition $definition {
        get {
            return $this->definition;
        }
        set(SettingDefinition $value) {
            $this->definition = $value;
        }
    }

    #[ORM\Id]
    #[ORM\ManyToOne(targetEntity: User::class)]
    #[ORM\JoinColumn(name: 'user_id', referencedColumnName: 'id', nullable: false, onDelete: 'CASCADE')]
    private User $user {
        get {
            return $this->user;
        }
        set(User $value) {
            $this->user = $value;
        }
    }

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
}
