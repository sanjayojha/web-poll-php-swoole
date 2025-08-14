<?php

// Add these lines for development error reporting
ini_set('display_errors', '1');
ini_set('display_startup_errors', '1');
error_reporting(E_ALL);

use App\Swoole\TaskHandler;
use App\Swoole\WebSocketHandler;
use App\Services\VoteService;
use App\Repositories\VoteRepository;
use App\Repositories\PollRepository;
use Swoole\WebSocket\Server;
use Swoole\Http\Request;
use Swoole\Http\Response;
use Swoole\Table;
use FastRoute\Dispatcher;

// Autoloader for our classes and vendor packages
require_once __DIR__ . '/../vendor/autoload.php';

// Loading env variables
$dotenv = Dotenv\Dotenv::createImmutable(__DIR__ . '/../');
$dotenv->load();

// Get the router dispatcher instance from our routes file
$dispatcher = require __DIR__ . '/../app/routes.php';

// Include our configuration and helper functions
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/logger.php';
require_once __DIR__ . '/../config/session.php';

$logger = getLogger();

$subscriptions = new Table(1024);
$subscriptions->column('poll_slug', Table::TYPE_STRING, 50);
$subscriptions->create();

$voteRepository = new VoteRepository(getDbPool());
$pollRepository = new PollRepository(getDbPool());
$voteService = new VoteService(getDbPool(), $pollRepository, $voteRepository);


// Instantiate our handlers
$webSocketHandler = new WebSocketHandler($subscriptions);
$taskHandler = new TaskHandler($subscriptions, $voteService);

$server = new Server("0.0.0.0", 9501);

// Remove this on production servers and use nginx/apache for static files and use reverse proxy for dynamic content
// This is just for development convenience
$server->set([
    'enable_static_handler' => true,
    'document_root' => __DIR__ . '/../public', // Point to your public directory
    'worker_num' => 2, // Number of worker processes
    'task_worker_num' => 4, // Number of task workers for background processing
    'task_enable_coroutine' => true, // Enable coroutine for task workers
    'log_file' => __DIR__ . '/../storage/logs/swoole.log', // Log file for Swoole
]);

// --- EVENT WIRING ---
$server->on('open', [$webSocketHandler, 'onOpen']);
$server->on('message', [$webSocketHandler, 'onMessage']);
$server->on('close', [$webSocketHandler, 'onClose']);

$server->on('task', [$taskHandler, 'onTask']);
$server->on('finish', [$taskHandler, 'onFinish']);


$server->on("Start", function (Server $server) {
    echo "Swoole http server is started on http://0.0.0.0:9501\n";
    echo "Access from your host: http://localhost:9501\n";
});

/**
 * Handle HTTP Requests
 */
$server->on('request', function (Request $request, Response $response) use ($dispatcher, $logger, $server) {

    try {
        $routeInfo = $dispatcher->dispatch($request->getMethod(), $request->server['request_uri']);

        switch ($routeInfo[0]) {
            case Dispatcher::NOT_FOUND:
                $response->status(404);
                $response->end('Not Found');
                break;

            case Dispatcher::METHOD_NOT_ALLOWED:
                $response->status(405);
                $response->end('Method Not Allowed');
                break;

            case Dispatcher::FOUND:
                [$controller, $method] = $routeInfo[1];
                $vars = $routeInfo[2];

                // 1. Instantiate the controller (constructor runs here)
                $controllerInstance = new $controller($request, $response, $server);

                // 2. Initialize class
                if (method_exists($controllerInstance, 'initialize')) {
                    $controllerInstance->initialize();
                }

                // 3. Check if response was already sent during initialization
                if (!$response->isWritable()) {
                    return;
                }

                // 4. Finally, call the target method (e.g., 'handleLogin')
                $content = $controllerInstance->$method($vars);

                // Only set response if it hasn't been sent already
                if (!$response->isWritable()) {
                    return;
                }

                $response->header('Content-Type', 'text/html');
                $response->end($content);
                break;
        }
    } catch (\Throwable $e) {
        // Log the full error to the file
        $logger->error($e->getMessage(), [
            'file' => $e->getFile(),
            'line' => $e->getLine(),
            'trace' => $e->getTraceAsString()
        ]);

        // Show a minimal message on the terminal
        echo "ERROR: {$e->getMessage()}\n";

        // Send a generic 500 error to the browser
        $response->status(500);
        $response->end('Internal Server Error');
    }
});

// $server->on("Request", function (Request $request, Response $response) {
//     $response->header("Content-Type", "text/plain");
//     $response->end("Hello from Swoole! Request URI: " . $request->server['request_uri'] . "\n");
// });

$server->start();
