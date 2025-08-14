<?php
// config/session.php
use App\Services\SessionManager;

function getSessionManager(): SessionManager
{
    static $sessionManager = null;
    if ($sessionManager === null) {
        // This will now only run once per worker process
        $sessionManager = new SessionManager();
    }
    return $sessionManager;
}
