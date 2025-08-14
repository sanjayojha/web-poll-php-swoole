<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Models\User;
use PDO;
use Swoole\Database\PDOPool;

class UserRepository
{
    public function __construct(private PDOPool $pool) {}

    public function findById(int $id): ?User
    {
        $pdo = null;
        try {
            /** @var PDO $pdo */
            $pdo = $this->pool->get();
            $stmt = $pdo->prepare('SELECT * FROM users WHERE id = ?');
            $stmt->execute([$id]);

            $userData = $stmt->fetch(PDO::FETCH_ASSOC);

            return $userData ? User::fromArray($userData) : null;
        } finally {
            if ($pdo) {
                $this->pool->put($pdo);
            }
        }
    }

    public function findByEmail(string $email): ?User
    {
        $pdo = null;
        try {
            echo "Coroutine ID: " . \Swoole\Coroutine::getCid() . PHP_EOL;
            /** @var PDO $pdo */
            $pdo = $this->pool->get();
            $stmt = $pdo->prepare('SELECT * FROM users WHERE email = ?');
            $stmt->execute([$email]);

            $userData = $stmt->fetch(PDO::FETCH_ASSOC);

            return $userData ? User::fromArray($userData) : null;
        } finally {
            if ($pdo) {
                $this->pool->put($pdo);
            }
        }
    }
}
