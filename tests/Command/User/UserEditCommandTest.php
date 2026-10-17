<?php

namespace App\Tests\Command\User;

use App\Entity\Security\User;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Tester\CommandTester;
use Symfony\Bundle\FrameworkBundle\Console\Application;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

class UserEditCommandTest extends KernelTestCase
{
    private CommandTester $commandTester;

    protected function setUp(): void
    {
        $kernel = self::bootKernel();
        $application = new Application($kernel);

        $command = $application->find('app:user:edit');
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

    public function testEditUserNotFound(): void
    {
        $this->commandTester->execute([
            'command' => 'app:user:edit',
            'username' => 'nonexistentuser',
        ]);

        $this->assertEquals(1, $this->commandTester->getStatusCode());
        $this->assertStringContainsString('User "nonexistentuser" was not found.', $this->commandTester->getDisplay());
    }

    public function testEditUsernameSuccess(): void
    {
        $user = $this->createUser('oldUsername');

        $this->commandTester->execute([
            'command' => 'app:user:edit',
            'username' => 'oldUsername',
            '--new-username' => 'newUsername',
        ]);

        $this->commandTester->assertCommandIsSuccessful();
        $this->assertStringContainsString('User "newUsername" was updated.', $this->commandTester->getDisplay());

        // Verify username was changed
        /** @var EntityManagerInterface $entityManager */
        $entityManager = static::getContainer()->get(EntityManagerInterface::class);
        $entityManager->refresh($user);

        $this->assertEquals('newUsername', $user->getUsername());
    }

    public function testEditUsernameAlreadyInUse(): void
    {
        $this->createUser('existingUser');
        $user = $this->createUser('userToRename');

        $this->commandTester->execute([
            'command' => 'app:user:edit',
            'username' => 'userToRename',
            '--new-username' => 'existingUser',
        ]);

        $this->assertEquals(1, $this->commandTester->getStatusCode());
        $this->assertStringContainsString('Username "existingUser" is already in use.', $this->commandTester->getDisplay());
    }

    public function testEditUsernameToSameValue(): void
    {
        $user = $this->createUser('sameUser');

        $this->commandTester->execute([
            'command' => 'app:user:edit',
            'username' => 'sameUser',
            '--new-username' => 'sameUser',
        ]);

        $this->commandTester->assertCommandIsSuccessful();
    }

    public function testEditPasswordSuccess(): void
    {
        $user = $this->createUser('passwordUser', true, 'oldPassword');

        $this->commandTester->execute([
            'command' => 'app:user:edit',
            'username' => 'passwordUser',
            '--password' => 'newPassword123',
        ]);

        $this->commandTester->assertCommandIsSuccessful();

        // Verify password was changed
        /** @var UserPasswordHasherInterface $passwordHasher */
        $passwordHasher = static::getContainer()->get(UserPasswordHasherInterface::class);

        $this->assertFalse($passwordHasher->isPasswordValid($user, 'oldPassword'));
        $this->assertTrue($passwordHasher->isPasswordValid($user, 'newPassword123'));
    }

    public function testEditEnableUser(): void
    {
        $user = $this->createUser('disabledUser', false);

        $this->commandTester->execute([
            'command' => 'app:user:edit',
            'username' => 'disabledUser',
            '--enable' => true,
        ]);

        $this->commandTester->assertCommandIsSuccessful();

        /** @var EntityManagerInterface $entityManager */
        $entityManager = static::getContainer()->get(EntityManagerInterface::class);
        $entityManager->refresh($user);

        $this->assertTrue($user->isEnabled());
    }

    public function testEditDisableUser(): void
    {
        $user = $this->createUser('enabledUser', true);

        $this->commandTester->execute([
            'command' => 'app:user:edit',
            'username' => 'enabledUser',
            '--disable' => true,
        ]);

        $this->commandTester->assertCommandIsSuccessful();

        /** @var EntityManagerInterface $entityManager */
        $entityManager = static::getContainer()->get(EntityManagerInterface::class);
        $entityManager->refresh($user);

        $this->assertFalse($user->isEnabled());
    }

    public function testEditBothEnableAndDisable(): void
    {
        $this->createUser('conflictUser');

        $this->commandTester->execute([
            'command' => 'app:user:edit',
            'username' => 'conflictUser',
            '--enable' => true,
            '--disable' => true,
        ]);

        $this->assertEquals(Command::INVALID, $this->commandTester->getStatusCode());
        $this->assertStringContainsString('Use either --enable or --disable, not both.', $this->commandTester->getDisplay());
    }

    public function testEditMultipleOptions(): void
    {
        $user = $this->createUser('multiEditUser', false, 'oldPassword');

        $this->commandTester->execute([
            'command' => 'app:user:edit',
            'username' => 'multiEditUser',
            '--new-username' => 'renamedUser',
            '--password' => 'newPassword123',
            '--enable' => true,
        ]);

        $this->commandTester->assertCommandIsSuccessful();
        $this->assertStringContainsString('User "renamedUser" was updated.', $this->commandTester->getDisplay());

        /** @var EntityManagerInterface $entityManager */
        $entityManager = static::getContainer()->get(EntityManagerInterface::class);
        $entityManager->refresh($user);

        $this->assertEquals('renamedUser', $user->getUsername());
        $this->assertTrue($user->isEnabled());

        /** @var UserPasswordHasherInterface $passwordHasher */
        $passwordHasher = static::getContainer()->get(UserPasswordHasherInterface::class);
        $this->assertTrue($passwordHasher->isPasswordValid($user, 'newPassword123'));
    }

    public function testEditWithEmptyNewUsername(): void
    {
        $user = $this->createUser('emptyNewUsername');

        $this->commandTester->execute([
            'command' => 'app:user:edit',
            'username' => 'emptyNewUsername',
            '--new-username' => '',
        ]);

        $this->commandTester->assertCommandIsSuccessful();

        /** @var EntityManagerInterface $entityManager */
        $entityManager = static::getContainer()->get(EntityManagerInterface::class);
        $entityManager->refresh($user);

        // Username should not change
        $this->assertEquals('emptyNewUsername', $user->getUsername());
    }

    public function testEditWithEmptyPassword(): void
    {
        $user = $this->createUser('emptyPassword', true, 'originalPassword');

        $this->commandTester->execute([
            'command' => 'app:user:edit',
            'username' => 'emptyPassword',
            '--password' => '',
        ]);

        $this->commandTester->assertCommandIsSuccessful();

        /** @var UserPasswordHasherInterface $passwordHasher */
        $passwordHasher = static::getContainer()->get(UserPasswordHasherInterface::class);

        // Password should not change
        $this->assertTrue($passwordHasher->isPasswordValid($user, 'originalPassword'));
    }

    public function testEditWithNoOptions(): void
    {
        $this->createUser('noOptionsUser');

        $this->commandTester->execute([
            'command' => 'app:user:edit',
            'username' => 'noOptionsUser',
        ]);

        // Should succeed but not change anything
        $this->commandTester->assertCommandIsSuccessful();
        $this->assertStringContainsString('User "noOptionsUser" was updated.', $this->commandTester->getDisplay());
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
