<?php declare(strict_types=1);

namespace App\OpenApi;

use App\Entity\User;

final class SchemaLoader
{
    public static function load(): void
    {
        class_exists(User::class);
    }
}
