<?php declare(strict_types=1);

namespace App\Service\UserManager;

use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use InvalidArgumentException;
use RuntimeException;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

final readonly class UserManagerService
{
    public function __construct(
        private EntityManagerInterface      $em,
        private UserPasswordHasherInterface $passwordHasher
    ) {}

    public function createUser(UserManagerDTO $data): User
    {
        if (!isset($data->email, $data->password, $data->name, $data->role)) {
            throw new InvalidArgumentException('Missing required fields');
        }

        if ($this->em->getRepository(User::class)->findOneBy(['email' => $data->email])) {
            throw new RuntimeException('Email already exists');
        }

        $user = new User();
        $user->email = $data->email;
        $user->name = $data->name;
        $user->role = $data->role;
        $user->passwordHash = $this->passwordHasher->hashPassword($user, $data->password);;

        $this->em->persist($user);
        $this->em->flush();

        return $user;
    }
}
