<?php

namespace App\Services;

use Redis;
use RedisException;

class SessionManager
{
    private $redis;
    private $prefix = 'session:';
    private $ttl = 3600; // 1 hour default

    public function __construct()
    {
        try {
            $this->redis = new Redis();
            $this->redis->connect($_ENV['REDIS_HOST'] ?? '127.0.0.1', $_ENV['REDIS_PORT'] ?? 6379);

            // Optional: authenticate if Redis has password
            if (!empty($_ENV['REDIS_PASSWORD'])) {
                $this->redis->auth($_ENV['REDIS_PASSWORD']);
            }

            // Optional: select database
            if (!empty($_ENV['REDIS_DB'])) {
                $this->redis->select((int)$_ENV['REDIS_DB']);
            }
        } catch (RedisException $e) {
            // In a real app, this should be logged by your logger service
            error_log('Failed to connect to Redis: ' . $e->getMessage());
            // This is a critical failure, we cannot proceed.
            throw $e;
        }
    }

    /**
     * Start a new session or continue existing one
     */
    public function start($sessionId = null): string
    {
        if (!$sessionId) {
            $sessionId = $this->generateSessionId();
        }
        return $sessionId;
    }

    /**
     * Set session data
     */
    public function set(string $sessionId, string $key, $value): bool
    {
        $sessionKey = $this->prefix . $sessionId;
        $this->redis->hSet($sessionKey, $key, serialize($value)); // Using serialize is more robust for objects
        $this->redis->hSet($sessionKey, '_last_activity', time());

        // Refresh the TTL on the whole session hash
        return $this->redis->expire($sessionKey, $this->ttl);
    }

    /**
     * Get session data
     */
    public function get(string $sessionId, ?string $key = null)
    {
        $sessionKey = $this->prefix . $sessionId;

        // If no key is specified, get all fields in the hash
        if ($key === null) {
            $allData = $this->redis->hGetAll($sessionKey);
            // Unserialize all values
            return array_map('unserialize', $allData);
        }
        $data = $this->redis->hGet($sessionKey, $key);

        if ($data === false) {
            return null;
        }

        // No need to update last_activity on read, it's less critical and adds write overhead
        return unserialize($data);
    }

    /**
     * Check if session exists and is valid
     */
    public function exists(string $sessionId): bool
    {
        $sessionKey = $this->prefix . $sessionId;
        return $this->redis->exists($sessionKey) > 0;
    }

    /**
     * Destroy session
     */
    public function destroy(string $sessionId): bool
    {
        $sessionKey = $this->prefix . $sessionId;
        return $this->redis->del($sessionKey) > 0;
    }

    /**
     * Regenerate session ID
     */
    public function regenerate(string $oldSessionId): string
    {
        $newSessionId = $this->generateSessionId();
        $oldSessionKey = $this->prefix . $oldSessionId;

        // Only attempt to rename if the old session actually exists
        if ($this->exists($oldSessionId)) {
            $newSessionKey = $this->prefix . $newSessionId;

            // Atomically rename the key in Redis
            $this->redis->rename($oldSessionKey, $newSessionKey);

            // Re-apply the TTL to the new key
            $this->redis->expire($newSessionKey, $this->ttl);
        }

        return $newSessionId;
    }

    /**
     * Set session TTL
     */
    public function setTtl(int $ttl): void
    {
        $this->ttl = $ttl;
    }

    /**
     * Generate secure session ID
     */
    private function generateSessionId(): string
    {
        return bin2hex(random_bytes(32));
    }

    /**
     * Get all session data
     */
    public function all(string $sessionId): ?array
    {
        return $this->get($sessionId);
    }

    /**
     * Remove specific key from session
     */
    public function remove(string $sessionId, string $key): bool
    {
        $sessionKey = $this->prefix . $sessionId;
        // HDEL removes the specified field and returns the number of fields removed (1 or 0).
        return $this->redis->hDel($sessionKey, $key) > 0;
    }

    /**
     * Flash data - set data that will be available for next request only
     */
    public function flash(string $sessionId, string $key, $value): bool
    {
        return $this->set($sessionId, '_flash_' . $key, $value);
    }

    /**
     * Get and remove flash data
     */
    public function getFlash(string $sessionId, string $key)
    {
        $flashKey = '_flash_' . $key;
        $value = $this->get($sessionId, $flashKey);
        if ($value !== null) {
            $this->remove($sessionId, $flashKey);
        }
        return $value;
    }

    /**
     * Close Redis connection
     */
    public function close(): void
    {
        if ($this->redis) {
            $this->redis->close();
        }
    }
}
