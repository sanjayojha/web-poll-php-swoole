<?php

declare(strict_types=1);

namespace App\Traits;

use App\Services\SessionManager;

trait SessionTrait
{
    protected SessionManager $sessionManager;
    protected ?string $sessionId = null;

    /**
     * Initialize session functionality
     */
    protected function initializeSession(): void
    {
        $this->sessionManager = getSessionManager();
        $this->handleSession();
    }

    /**
     * Handle session initialization
     */
    protected function handleSession(): void
    {
        // Get session ID from cookie
        $this->sessionId = $this->request->cookie['session_id'] ?? null;

        // If no session ID or session doesn't exist, create new one
        if (!$this->sessionId || !$this->sessionManager->exists($this->sessionId)) {
            $this->sessionId = $this->sessionManager->start();
            $this->setCookie('session_id', $this->sessionId, time() + 3600);
        }
    }

    /**
     * Get session data
     */
    protected function getSession(?string $key = null)
    {
        return $this->sessionManager->get($this->sessionId, $key);
    }

    /**
     * Set session data
     */
    protected function setSession(?string $key, $value): bool
    {
        return $this->sessionManager->set($this->sessionId, $key, $value);
    }

    /**
     * Remove session data
     */
    protected function removeSession(string $key): bool
    {
        return $this->sessionManager->remove($this->sessionId, $key);
    }

    /**
     * Destroy current session
     */
    protected function destroySession(): bool
    {
        $result = $this->sessionManager->destroy($this->sessionId);
        $this->setCookie('session_id', '', time() - 3600); // Expire cookie
        return $result;
    }

    /**
     * Flash message for next request
     */
    protected function flash(string $key, $value): bool
    {
        return $this->sessionManager->flash($this->sessionId, $key, $value);
    }

    /**
     * Get and remove flash message
     */
    protected function getFlash(string $key)
    {
        return $this->sessionManager->getFlash($this->sessionId, $key);
    }

    /**
     * Enhanced render method with session data
     */
    protected function renderWithSession(string $template, array $data = []): string
    {
        // Add session data to template variables
        $data['session'] = [
            'user' => $this->getUser(),
            'flash_message' => $this->getFlash('message'),
            'flash_error' => $this->getFlash('error'),
            'flash_success' => $this->getFlash('success'),
        ];

        return $this->render($template, $data);
    }

    /**
     * Check if user is authenticated
     */
    protected function isAuthenticated(): bool
    {
        return $this->getSession('user_id') !== null;
    }

    /**
     * Get authenticated user data
     */
    protected function getUser(): ?array
    {
        $userId = $this->getSession('user_id');
        if (!$userId) {
            return null;
        }

        return [
            'id' => $userId,
            'username' => $this->getSession('username'),
            'email' => $this->getSession('email'),
            // Add other user fields as needed
        ];
    }

    /**
     * Login user
     */
    protected function loginUser(array $userData): bool
    {
        $this->setSession('user_id', $userData['id']);
        $this->setSession('username', $userData['username']);
        $this->setSession('email', $userData['email'] ?? '');
        $this->setSession('login_time', time());

        return true;
    }

    /**
     * Logout user
     */
    protected function logoutUser(): bool
    {
        return $this->destroySession();
    }
}
