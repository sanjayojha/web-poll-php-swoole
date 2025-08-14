<?php

declare(strict_types=1);

use Swoole\Database\PDOConfig;
use Swoole\Database\PDOPool;

function getDbPool(): PDOPool
{
    static $pool = null;

    if ($pool === null) {
        $config = (new PDOConfig())
            ->withHost($_ENV['DB_HOST'])
            ->withPort((int)$_ENV['DB_PORT'])
            ->withDbName($_ENV['DB_DATABASE'])
            ->withCharset('utf8mb4')
            ->withUsername($_ENV['DB_USERNAME'])
            ->withPassword($_ENV['DB_PASSWORD']);

        // The size of the pool (number of connections)
        $pool = new PDOPool($config, 10);
    }

    return $pool;
}
