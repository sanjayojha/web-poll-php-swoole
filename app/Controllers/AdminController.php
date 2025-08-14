<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Traits\AuthCheckTrait;

class AdminController extends BaseController
{
    use AuthCheckTrait;

    public function initialize(): void
    {
        if (!$this->requireRole(['admin'])) {
            return; // Response already sent
        }
    }

    public function index(): string
    {
        return $this->render('admin/index.html.twig', [
            'user' => $this->getUser()
        ]);
    }
}
