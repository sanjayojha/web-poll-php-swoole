<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Repositories\UserRepository;
use App\Traits\SessionTrait;

final class AuthController extends BaseController
{
    use SessionTrait; // Use our session API

    private UserRepository $userRepository;

    public function initialize(): void
    {
        $this->initializeSession();
        $this->userRepository = new UserRepository(getDbPool());
    }


    public function showLoginForm(): string
    {
        // If user is already logged in, redirect to dashboard
        if ($this->isAuthenticated()) {
            $this->redirect('/dashboard');
            return '';
        }
        return $this->renderWithSession('auth/login.html.twig');
    }

    public function handleLogin(): void
    {
        $email = $this->getPost('email');
        $password = $this->getPost('password');

        $user = $this->userRepository->findByEmail($email);

        // Verify user exists and password is correct
        if (!$user || !$user->verifyPassword($password)) {
            $this->flash('error', 'Invalid email or password provided.');
            $this->redirect('/login');
            return;
        }

        // Check if user account is active
        if (!$user->isActive()) {
            $this->flash('error', 'Your account is not active. Please contact support.');
            $this->redirect('/login');
            return;
        }

        // Regenerate session ID to prevent session fixation attacks
        $this->sessionId = $this->sessionManager->regenerate($this->sessionId);
        $this->setCookie('session_id', $this->sessionId, time() + 3600);

        // Use the login helper from our trait
        $this->loginUser([
            'id' => $user->getId(),
            'username' => $user->getName(),
            'email' => $user->getEmail(),
            'role' => $user->getRole(),
        ]);

        $this->redirect('/dashboard');
    }

    public function logout(): void
    {
        $this->logoutUser();
        $this->redirect('/login');
    }
}
