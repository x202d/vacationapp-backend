<?php

namespace App\Tests\Command\User;

use App\Entity\Security\User;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Tester\CommandTester;
use Symfony\Bundle\FrameworkBundle\Console\Application;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

class UserEnableCommandTest extends KernelTestCase
{
    private CommandTester $commandTester;

    protected function setUp(): void
    {
        $kernel = self::bootKernel();
        $application = new Application($kernel);

        $command = $application->find('app:user:enable');
        $this->commandTester = new CommandTester($command);
    }

    protected function tearDown(): void
    {
        /** @var EntityManagerInterface $entityManager */
        $entityManager = static::getContainer()->get(EntityManagerInterface::class);

        // Clean up test users
        $users = $entityManager->getRepository(User::class)->findAll();
        foreach ($users as $user) {
            $entityManager->remove($user);
        }
        $entityManager->flush();

        parent::tearDown();
    }

    public function testEnableUserSuccess(): void
    {
        $user = $this->createUser('disabledUser', false);

        $this->commandTester->execute([
            'command' => 'app:user:enable',
            'username' => 'disabledUser',
        ]);

        $this->commandTester->assertCommandIsSuccessful();
        $this->assertStringContainsString('User "disabledUser" was enabled.', $this->commandTester->getDisplay());

        // Verify user was enabled
        /** @var EntityManagerInterface $entityManager */
        $entityManager = static::getContainer()->get(EntityManagerInterface::class);
        $entityManager->refresh($user);

        $this->assertTrue($user->isEnabled());
    }

    public function testEnableUserNotFound(): void
    {
        $this->commandTester->execute([
            'command' => 'app:user:enable',
            'username' => 'nonexistentuser',
        ]);

        $this->assertEquals(1, $this->commandTester->getStatusCode());
        $this->assertStringContainsString('User "nonexistentuser" was not found.', $this->commandTester->getDisplay());
    }

    public function testEnableAlreadyEnabledUser(): void
    {
        $user = $this->createUser('alreadyEnabled', true);

        $this->commandTester->execute([
            'command' => 'app:user:enable',
            'username' => 'alreadyEnabled',
        ]);

        // Should still succeed
        $this->commandTester->assertCommandIsSuccessful();
        $this->assertStringContainsString('User "alreadyEnabled" was enabled.', $this->commandTester->getDisplay());

        /** @var EntityManagerInterface $entityManager */
        $entityManager = static::getContainer()->get(EntityManagerInterface::class);
        $entityManager->refresh($user);

        $this->assertTrue($user->isEnabled());
    }

    private function createUser(string $username, bool $enabled = true, string $password = 'password123'): User
    {
        /** @var EntityManagerInterface $entityManager */
        $entityManager = static::getContainer()->get(EntityManagerInterface::class);
        /** @var UserPasswordHasherInterface $passwordHasher */
        $passwordHasher = static::getContainer()->get(UserPasswordHasherInterface::class);

        $user = new User();
        $user
            ->setUsername($username)
            ->setPassword($passwordHasher->hashPassword($user, $password))
            ->setEnabled($enabled);

        $entityManager->persist($user);
        $entityManager->flush();

        return $user;
    }
}
