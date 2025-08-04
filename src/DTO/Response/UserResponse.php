<?php declare(strict_types=1);

namespace App\DTO\Response;

use App\Entity\User;

final class UserResponse
{
    public int $id;
    public string $name;
    public string $email;
    public string $role;
    public string $createdAt;
    public ?string $updatedAt;

    public function __construct(User $user)
    {
        $this->id = $user->getId();
        $this->name = $user->name;
        $this->email = $user->email;
        $this->role = $user->role->name;
        $this->createdAt = $user->getCreatedAt()->format('d.m.Y H:i:s');
        $this->updatedAt = $user->getUpdatedAt()?->format('d.m.Y H:i:s');
    }
}
