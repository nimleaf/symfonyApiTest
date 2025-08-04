<?php declare(strict_types=1);

namespace App\Service\UserManager;

use App\Enum\UserRole;
use InvalidArgumentException;
use Symfony\Component\HttpFoundation\Request;

final class UserManagerDTO
{
    public string $email;
    public string $name;
    public UserRole $role;
    public string $password;

    public static function fromRequest(Request $request): self
    {
        $data = json_decode($request->getContent(), true);

        if (!isset($data['email'], $data['name'], $data['role'], $data['password'])) {
            throw new InvalidArgumentException('Missing required fields');
        }

        if (!UserRole::tryFrom($data['role'])) {
            throw new InvalidArgumentException('Invalid role');
        }

        $dto = new self();
        $dto->email = $data['email'];
        $dto->name = $data['name'];
        $dto->role = UserRole::from($data['role']);
        $dto->password = $data['password'];

        return $dto;
    }
}
