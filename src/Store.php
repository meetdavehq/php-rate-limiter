<?php

declare(strict_types=1);

namespace Meetdavehq\RateLimit;

/**
 * Storage backend for rate limit counters.
 *
 * Implement this for Redis, APCu, Memcached, DB, etc.
 */
interface Store
{
    /**
     * Atomically increment hits for $key within the window ending at $resetAt.
     * If the key is missing or the stored window ended, start a new window at 1.
     *
     * @return array{hits: int, reset_at: int}
     */
    public function hit(string $key, int $decaySeconds, int $now): array;

    /**
     * Current hits without incrementing. Returns null if no window is active.
     *
     * @return array{hits: int, reset_at: int}|null
     */
    public function get(string $key, int $now): ?array;

    /**
     * Clear a key (tests / admin unlock).
     */
    public function clear(string $key): void;
}
