<?php

namespace App\Command\User;

use LogicException;
use App\Entity\Security\User;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Question\Question;
use Symfony\Component\Console\Style\SymfonyStyle;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Helper\QuestionHelper;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

#[AsCommand(
    name: 'app:user:create',
    description: 'Creates a new user.',
)]
class UserCreateCommand extends Command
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
                'Username',
            )
            ->addOption(
                'password',
                null,
                InputOption::VALUE_REQUIRED,
                'Password (if not provided, you will be asked interactively)',
            );
    }

    protected function execute(
        InputInterface $input,
        OutputInterface $output,
    ): int {
        $io = new SymfonyStyle($input, $output);

        $username = $input->getArgument('username');

        if (!is_string($username) || '' === trim($username)) {
            $io->error('Username must not be empty.');

            return Command::INVALID;
        }

        $username = trim($username);

        $existingUser = $this->entityManager
            ->getRepository(User::class)
            ->findOneBy(['username' => $username]);

        if (null !== $existingUser) {
            $io->error(sprintf(
                'User "%s" already exists.',
                $username,
            ));

            return Command::FAILURE;
        }

        $password = $input->getOption('password');

        if (null === $password) {
            $helper = $this->getHelper('question');

            $question = new Question('Password: ');
            $question->setHidden(true);
            $question->setHiddenFallback(false);

            if (!$helper instanceof QuestionHelper) {
                throw new LogicException('Question helper not available.');
            }

            $password = $helper->ask($input, $output, $question);

            if (!is_string($password) || '' === $password) {
                $io->error('Password must not be empty.');

                return Command::INVALID;
            }
        }

        $user = new User();
        $user
            ->setUsername($username)
            ->setPassword(
                $this->passwordHasher->hashPassword(
                    $user,
                    $password,
                ),
            );

        $this->entityManager->persist($user);
        $this->entityManager->flush();

        $io->success(sprintf(
            'User "%s" was created.',
            $username,
        ));

        return Command::SUCCESS;
    }
}
