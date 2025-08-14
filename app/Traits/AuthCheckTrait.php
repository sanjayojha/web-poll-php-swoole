<?php

namespace App\Traits;

trait AuthCheckTrait
{
    use SessionTrait;

    protected function requireAuthentication(): bool
    {

        if (!$this->isAuthenticated()) {
            $this->handleAuthFailure();
            return false;
        }

        return true;
    }

    protected function requireRole(array $roles): bool
    {
        if (!$this->requireAuthentication()) {
            return false;
        }

        $userRole = $this->getSession('role');
        if (!$userRole || !in_array($userRole, $roles)) {
            $this->handleAuthorizationFailure();
            return false;
        }

        return true;
    }

    /**
     * Handle authentication failure - redirect to login
     */
    private function handleAuthFailure(string $message = 'Authentication required'): void
    {
        $this->response->status(302);
        $this->response->header('Location', '/login?message=' . urlencode($message));
        $this->response->end();
    }

    /**
     * Handle authorization failure - access denied
     */
    private function handleAuthorizationFailure(string $message = 'Access denied'): void
    {
        $this->response->status(403);
        $this->response->header('Content-Type', 'text/html');
        $this->response->end("
            <html>
                <body>
                    <h1>Access Denied</h1>
                    <p>{$message}</p>
                    <a href='/'>Go Home</a> | <a href='/logout'>Logout</a>
                </body>
            </html>
        ");
    }
}
