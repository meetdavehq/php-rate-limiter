<?php

declare(strict_types=1);

namespace Meetdavehq\RateLimit;

/**
 * In-process fixed-window store (single PHP worker / CLI / tests).
 * For multi-server APIs, implement Store with Redis.
 */
final class ArrayStore implements Store
{
    /** @var array<string, array{hits: int, reset_at: int}> */
    private array $buckets = [];

    public function hit(string $key, int $decaySeconds, int $now): array
    {
        $current = $this->buckets[$key] ?? null;
        if ($current === null || $current['reset_at'] <= $now) {
            $bucket = ['hits' => 1, 'reset_at' => $now + $decaySeconds];
            $this->buckets[$key] = $bucket;
            return $bucket;
        }
        $current['hits']++;
        $this->buckets[$key] = $current;
        return $current;
    }

    public function get(string $key, int $now): ?array
    {
        $current = $this->buckets[$key] ?? null;
        if ($current === null || $current['reset_at'] <= $now) {
            return null;
        }
        return $current;
    }

    public function clear(string $key): void
    {
        unset($this->buckets[$key]);
    }
}
