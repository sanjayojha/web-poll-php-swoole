<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Traits\AuthCheckTrait;

class DashboardController extends BaseController
{
    use AuthCheckTrait;

    public function initialize(): void
    {
        $this->initializeSession();
        if (!$this->requireAuthentication()) {
            return; // Response already sent
        }
    }

    public function index(): string
    {
        // Use getUser() from SessionTrait
        $user = $this->getUser();
        return $this->render('userdashboard/index.html.twig', [
            'user' => $user
        ]);
    }
}
