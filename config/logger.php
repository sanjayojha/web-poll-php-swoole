<?php

declare(strict_types=1);

use Monolog\Logger;
use Monolog\Handler\StreamHandler;
use Psr\Log\LoggerInterface;
use Monolog\Level;

function getLogger(): LoggerInterface
{
    static $logger = null;

    if ($logger === null) {
        $logger = new Logger('polling-app');
        $logFile = __DIR__ . '/../storage/logs/app.log';

        // Ensure the directory exists
        $logDir = dirname($logFile);
        if (!is_dir($logDir)) {
            mkdir($logDir, 0775, true);
        }

        $logger->pushHandler(new StreamHandler($logFile, Level::Debug));
    }

    return $logger;
}
