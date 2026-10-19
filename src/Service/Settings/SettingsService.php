<?php

namespace App\Service\Settings;

use LogicException;
use App\Entity\Security\User;
use App\Entity\Settings\UserSetting;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Exception\ORMException;
use Doctrine\ORM\OptimisticLockException;
use App\Entity\Settings\SettingDefinition;
use Symfony\Bundle\SecurityBundle\Security;

final readonly class SettingsService
{
    public function __construct(
        private EntityManagerInterface $em,
        private Security $security,
    ) {
    }

    /**
     * @throws OptimisticLockException
     * @throws ORMException
     */
    public function get(string $key, ?User $user = null): string|int|bool
    {
        $definition = $this->em->find(SettingDefinition::class, $key)
            ?? throw new LogicException(sprintf('Setting "%s" does not exist.', $key));

        $user ??= $this->security->getUser();

        $stored = $user instanceof User
            ? $this->em->find(UserSetting::class, ['user' => $user->getId(), 'definition' => $key])
            : null;

        return $definition->getType()->cast($stored?->getValue() ?? $definition->getDefaultValue());
    }
}
