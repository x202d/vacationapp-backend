<?php

namespace App\Command\User;

use App\Entity\Security\User;
use Doctrine\ORM\EntityManagerInterface;
use App\Service\Security\ApiTokenService;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Style\SymfonyStyle;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;

#[AsCommand(
    name: 'app:user:disable',
    description: 'Disables a user and revokes all active tokens.',
)]
class UserDisableCommand extends Command
{
    public function __construct(
        private readonly EntityManagerInterface $entityManager,
        private readonly ApiTokenService $apiTokenService,
    ) {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this->addArgument(
            'username',
            InputArgument::REQUIRED,
            'Username',
        );
    }

    protected function execute(
        InputInterface $input,
        OutputInterface $output,
    ): int {
        $io = new SymfonyStyle($input, $output);

        $username = $input->getArgument('username');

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

        $user->setEnabled(false);

        $this->apiTokenService->revokeAllTokens($user);

        $io->success(sprintf(
            'User "%s" was disabled.',
            $username,
        ));

        return Command::SUCCESS;
    }
}
