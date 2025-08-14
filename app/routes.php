<?php

use App\Controllers\AuthController;
use App\Controllers\DashboardController;
use App\Controllers\HomeController;
use App\Controllers\UserController;
use App\Controllers\PollController;
use FastRoute\RouteCollector;
use function FastRoute\simpleDispatcher;

return simpleDispatcher(function (RouteCollector $r) {
    // Public routes
    $r->addRoute('GET', '/', [HomeController::class, 'index']);
    $r->addRoute('GET', '/login', [AuthController::class, 'showLoginForm']);
    $r->addRoute('POST', '/login', [AuthController::class, 'handleLogin']);

    // Protected routes
    $r->addRoute('GET', '/logout', [AuthController::class, 'logout']);
    $r->addRoute('GET', '/dashboard', [DashboardController::class, 'index']);
    $r->addRoute('GET', '/users/{id:\d+}', [UserController::class, 'show']);

    $r->addRoute('GET', '/poll/{slug:[a-zA-Z0-9]+}', [PollController::class, 'show']);
    $r->addRoute('POST', '/poll/{slug:[a-zA-Z0-9]+}/vote', [PollController::class, 'handleVote']);
    $r->addRoute('GET', '/polls/create', [PollController::class, 'showCreateForm']);
    $r->addRoute('POST', '/polls/create', [PollController::class, 'handleCreate']);
});
