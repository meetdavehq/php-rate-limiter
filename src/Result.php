<?php

declare(strict_types=1);

namespace Meetdavehq\RateLimit;

/**
 * Outcome of a rate-limit check / attempt.
 */
final class Result
{
    public function __construct(
        public readonly bool $allowed,
        public readonly int $limit,
        public readonly int $remaining,
        public readonly int $retryAfter,
        public readonly int $resetAt
    ) {
    }

    /**
     * Headers useful for HTTP 429 / RFC 6585 style responses.
     *
     * @return array<string, string>
     */
    public function headers(): array
    {
        return [
            'X-RateLimit-Limit' => (string) $this->limit,
            'X-RateLimit-Remaining' => (string) max(0, $this->remaining),
            'X-RateLimit-Reset' => (string) $this->resetAt,
            'Retry-After' => (string) max(0, $this->retryAfter),
        ];
    }
}
