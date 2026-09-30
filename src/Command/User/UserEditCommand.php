<?php

namespace App\Command\User;

use App\Entity\Security\User;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Style\SymfonyStyle;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

#[AsCommand(
    name: 'app:user:edit',
    description: 'Edits an existing user.',
)]
class UserEditCommand extends Command
{
    public function __construct(
        private readonly EntityManagerInterface $entityManager,
        private readonly UserPasswordHasherInterface $passwordHasher,
    ) {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this
            ->addArgument(
                'username',
                InputArgument::REQUIRED,
                'Current username',
            )
            ->addOption(
                'new-username',
                null,
                InputOption::VALUE_REQUIRED,
                'New username',
            )
            ->addOption(
                'password',
                null,
                InputOption::VALUE_REQUIRED,
                'New password',
            )
            ->addOption(
                'enable',
                null,
                InputOption::VALUE_NONE,
                'Enable the user',
            )
            ->addOption(
                'disable',
                null,
                InputOption::VALUE_NONE,
                'Disable the user',
            );
    }

    protected function execute(
        InputInterface $input,
        OutputInterface $output,
    ): int {
        $io = new SymfonyStyle($input, $output);

        $username = $input->getArgument('username');

        if (!is_string($username)) {
            return Command::INVALID;
        }

        /** @var User|null $user */
        $user = $this->entityManager
            ->getRepository(User::class)
            ->findOneBy(['username' => $username]);

        if (null === $user) {
            $io->error(sprintf(
                'User "%s" was not found.',
                $username,
            ));

            return Command::FAILURE;
        }

        $newUsername = $input->getOption('new-username');
        $password = $input->getOption('password');

        if (is_string($newUsername) && '' !== trim($newUsername)) {
            $newUsername = trim($newUsername);

            /** @var User|null $existingUser */
            $existingUser = $this->entityManager
                ->getRepository(User::class)
                ->findOneBy(['username' => $newUsername]);

            if (null !== $existingUser && $existingUser !== $user) {
                $io->error(sprintf(
                    'Username "%s" is already in use.',
                    $newUsername,
                ));

                return Command::FAILURE;
            }

            $user->setUsername($newUsername);
        }

        if (is_string($password) && '' !== $password) {
            $user->setPassword(
                $this->passwordHasher->hashPassword(
                    $user,
                    $password,
                ),
            );
        }

        if ($input->getOption('enable') && $input->getOption('disable')) {
            $io->error('Use either --enable or --disable, not both.');

            return Command::INVALID;
        }

        if ($input->getOption('enable')) {
            $user->setEnabled(true);
        }

        if ($input->getOption('disable')) {
            $user->setEnabled(false);
        }

        $this->entityManager->flush();

        $io->success(sprintf(
            'User "%s" was updated.',
            $user->getUsername(),
        ));

        return Command::SUCCESS;
    }
}
