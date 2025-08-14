<?php

declare(strict_types=1);

namespace App\DTOs;

final readonly class UserDTO
{
    public function __construct(
        public int $id,
        public string $name,
        public string $email,
        public string $role,
        public string $status,
        public string $createdAt
    ) {}
}
