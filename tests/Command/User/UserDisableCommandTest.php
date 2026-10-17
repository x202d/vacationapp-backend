<?php

namespace App\Tests\Command\User;

use App\Entity\Security\User;
use App\Entity\Security\ApiToken;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Tester\CommandTester;
use Symfony\Bundle\FrameworkBundle\Console\Application;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

class UserDisableCommandTest extends KernelTestCase
{
    private CommandTester $commandTester;

    protected function setUp(): void
    {
        $kernel = self::bootKernel();
        $application = new Application($kernel);

        $command = $application->find('app:user:disable');
        $this->commandTester = new CommandTester($command);
    }

    protected function tearDown(): void
    {
        /** @var EntityManagerInterface $entityManager */
        $entityManager = static::getContainer()->get(EntityManagerInterface::class);

        // Clean up test tokens first
        $tokens = $entityManager->getRepository(ApiToken::class)->findAll();
        foreach ($tokens as $token) {
            $entityManager->remove($token);
        }
        $entityManager->flush();

        // Clean up test users
        $users = $entityManager->getRepository(User::class)->findAll();
        foreach ($users as $user) {
            $entityManager->remove($user);
        }
        $entityManager->flush();

        parent::tearDown();
    }

    public function testDisableUserSuccess(): void
    {
        $user = $this->createUser('userToDisable');

        $this->commandTester->execute([
            'command' => 'app:user:disable',
            'username' => 'userToDisable',
        ]);

        $this->commandTester->assertCommandIsSuccessful();
        $this->assertStringContainsString('User "userToDisable" was disabled.', $this->commandTester->getDisplay());

        // Verify user was disabled
        /** @var EntityManagerInterface $entityManager */
        $entityManager = static::getContainer()->get(EntityManagerInterface::class);
        $entityManager->refresh($user);

        $this->assertFalse($user->isEnabled());
    }

    public function testDisableUserNotFound(): void
    {
        $this->commandTester->execute([
            'command' => 'app:user:disable',
            'username' => 'nonexistentuser',
        ]);

        $this->assertEquals(1, $this->commandTester->getStatusCode());
        $this->assertStringContainsString('User "nonexistentuser" was not found.', $this->commandTester->getDisplay());
    }

    public function testDisableUserRevokesAllTokens(): void
    {
        $user = $this->createUser('userWithTokens');

        // Create tokens for the user
        /** @var EntityManagerInterface $entityManager */
        $entityManager = static::getContainer()->get(EntityManagerInterface::class);

        $token1 = new ApiToken();
        $token1->setUser($user)->setTokenHash('hash1');
        $entityManager->persist($token1);

        $token2 = new ApiToken();
        $token2->setUser($user)->setTokenHash('hash2');
        $entityManager->persist($token2);

        $entityManager->flush();

        // Disable the user
        $this->commandTester->execute([
            'command' => 'app:user:disable',
            'username' => 'userWithTokens',
        ]);

        $this->commandTester->assertCommandIsSuccessful();

        // Verify all tokens were revoked
        $entityManager->refresh($token1);
        $entityManager->refresh($token2);

        $this->assertTrue($token1->isRevoked());
        $this->assertTrue($token2->isRevoked());
    }

    public function testDisableAlreadyDisabledUser(): void
    {
        $user = $this->createUser('alreadyDisabled');
        $user->setEnabled(false);

        /** @var EntityManagerInterface $entityManager */
        $entityManager = static::getContainer()->get(EntityManagerInterface::class);
        $entityManager->flush();

        $this->commandTester->execute([
            'command' => 'app:user:disable',
            'username' => 'alreadyDisabled',
        ]);

        // Should still succeed, just sets enabled to false again
        $this->commandTester->assertCommandIsSuccessful();
        $this->assertStringContainsString('User "alreadyDisabled" was disabled.', $this->commandTester->getDisplay());
    }

    private function createUser(string $username, string $password = 'password123'): User
    {
        /** @var EntityManagerInterface $entityManager */
        $entityManager = static::getContainer()->get(EntityManagerInterface::class);
        /** @var UserPasswordHasherInterface $passwordHasher */
        $passwordHasher = static::getContainer()->get(UserPasswordHasherInterface::class);

        $user = new User();
        $user
            ->setUsername($username)
            ->setPassword($passwordHasher->hashPassword($user, $password))
            ->setEnabled(true);

        $entityManager->persist($user);
        $entityManager->flush();

        return $user;
    }
}
