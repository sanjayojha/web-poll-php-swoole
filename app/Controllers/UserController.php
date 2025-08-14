<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Repositories\UserRepository;

class UserController extends BaseController
{
    private UserRepository $userRepository;


    public function initialize(): void
    {
        $this->userRepository = new UserRepository(getDbPool());
    }

    public function show(array $vars): string
    {

        $userId = (int)$vars['id'];
        $user = $this->userRepository->findById($userId);

        if (!$user) {
            // In a real app, you would render a 404 page.
            // Note: We don't use die() or exit() in Swoole.
            // We just return a response.
            http_response_code(404); // This might not work as expected in Swoole
            return $this->render('error/404.html.twig');
        }

        return $this->render('user/show.html.twig', [
            'user' => $user
        ]);
    }
}
