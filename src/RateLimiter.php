<?php

declare(strict_types=1);

namespace Meetdavehq\RateLimit;

/**
 * Fixed-window rate limiter for APIs and login throttling.
 *
 * Real-life source:
 * @see https://stackoverflow.com/questions/13175050/how-to-implement-rate-limiting-using-redis
 * @see https://stackoverflow.com/questions/4257678/php-rate-limiting-client
 * @see https://stackoverflow.com/questions/667508/whats-a-good-rate-limiting-algorithm
 */
final class RateLimiter
{
    public function __construct(
        private readonly Store $store = new ArrayStore()
    ) {
    }

    /**
     * Record one attempt. Returns whether it is still within the limit.
     *
     * @param string   $key          Unique bucket (e.g. "login:ip:1.2.3.4" or "api:user:42")
     * @param int      $maxAttempts  Max hits per window
     * @param int      $decaySeconds Window length in seconds
     * @param int|null $now          Override clock (tests)
     */
    public function attempt(string $key, int $maxAttempts, int $decaySeconds, ?int $now = null): Result
    {
        $this->assertPositive($maxAttempts, 'maxAttempts');
        $this->assertPositive($decaySeconds, 'decaySeconds');
        $now ??= time();

        $bucket = $this->store->hit($key, $decaySeconds, $now);
        return $this->toResult($bucket, $maxAttempts, $now);
    }

    /**
     * Check remaining capacity without consuming a hit.
     */
    public function status(string $key, int $maxAttempts, ?int $now = null): Result
    {
        $this->assertPositive($maxAttempts, 'maxAttempts');
        $now ??= time();
        $bucket = $this->store->get($key, $now);
        if ($bucket === null) {
            return new Result(
                allowed: true,
                limit: $maxAttempts,
                remaining: $maxAttempts,
                retryAfter: 0,
                resetAt: $now
            );
        }
        return $this->toResult($bucket, $maxAttempts, $now, consumed: false);
    }

    /**
     * True if another attempt would still be allowed (does not increment).
     */
    public function tooManyAttempts(string $key, int $maxAttempts, ?int $now = null): bool
    {
        return !$this->status($key, $maxAttempts, $now)->allowed;
    }

    public function clear(string $key): void
    {
        $this->store->clear($key);
    }

    public function store(): Store
    {
        return $this->store;
    }

    /**
     * @param array{hits: int, reset_at: int} $bucket
     */
    private function toResult(array $bucket, int $maxAttempts, int $now, bool $consumed = true): Result
    {
        $hits = $bucket['hits'];
        $resetAt = $bucket['reset_at'];
        // attempt: this hit counts if hits <= limit; status: room left if hits < limit
        $allowed = $consumed ? ($hits <= $maxAttempts) : ($hits < $maxAttempts);
        $remaining = max(0, $maxAttempts - $hits);
        $retryAfter = $allowed ? 0 : max(0, $resetAt - $now);

        return new Result(
            allowed: $allowed,
            limit: $maxAttempts,
            remaining: $remaining,
            retryAfter: $retryAfter,
            resetAt: $resetAt
        );
    }

    private function assertPositive(int $n, string $name): void
    {
        if ($n < 1) {
            throw new \InvalidArgumentException("{$name} must be >= 1");
        }
    }
}
