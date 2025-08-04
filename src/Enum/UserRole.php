<?php declare(strict_types=1);

namespace App\Enum;

enum UserRole: string
{
    case ROLE_ADMIN = 'admin';
    case ROLE_AUTHOR = 'author';
    case ROLE_READER = 'reader';
}
