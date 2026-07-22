<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/src/Store.php';
require_once dirname(__DIR__) . '/src/ArrayStore.php';
require_once dirname(__DIR__) . '/src/Result.php';
require_once dirname(__DIR__) . '/src/RateLimiter.php';

use Meetdavehq\RateLimit\ArrayStore;
use Meetdavehq\RateLimit\RateLimiter;

function assert_true(bool $c, string $m): void
{
    if (!$c) {
        fwrite(STDERR, "FAIL: $m\n");
        exit(1);
    }
    echo "PASS: $m\n";
}

$now = 1_700_000_000;
$limiter = new RateLimiter(new ArrayStore());

// Allow 3 per 60s
$r1 = $limiter->attempt('ip:1', 3, 60, $now);
assert_true($r1->allowed && $r1->remaining === 2, 'first attempt');
$r2 = $limiter->attempt('ip:1', 3, 60, $now);
assert_true($r2->allowed && $r2->remaining === 1, 'second attempt');
$r3 = $limiter->attempt('ip:1', 3, 60, $now);
assert_true($r3->allowed && $r3->remaining === 0, 'third attempt');
$r4 = $limiter->attempt('ip:1', 3, 60, $now);
assert_true(!$r4->allowed, 'fourth blocked');
assert_true($r4->retryAfter === 60, 'retry-after full window');
assert_true($r4->resetAt === $now + 60, 'reset_at');

// status does not consume
$status = $limiter->status('ip:1', 3, $now);
assert_true(!$status->allowed, 'status still blocked');

// new window after decay
$after = $limiter->attempt('ip:1', 3, 60, $now + 60);
assert_true($after->allowed && $after->remaining === 2, 'window reset');

// separate keys
$a = $limiter->attempt('user:a', 1, 10, $now);
$b = $limiter->attempt('user:b', 1, 10, $now);
assert_true($a->allowed && $b->allowed, 'isolated keys');
assert_true(!$limiter->attempt('user:a', 1, 10, $now)->allowed, 'user:a exhausted');

// clear
$limiter->clear('user:a');
assert_true($limiter->attempt('user:a', 1, 10, $now)->allowed, 'after clear');

// headers
$h = $limiter->attempt('hdr', 5, 30, $now)->headers();
assert_true(isset($h['X-RateLimit-Limit'], $h['X-RateLimit-Remaining'], $h['Retry-After']), 'headers');

// validation
try {
    $limiter->attempt('x', 0, 10, $now);
    assert_true(false, 'maxAttempts 0 should throw');
} catch (InvalidArgumentException) {
    assert_true(true, 'maxAttempts 0 throws');
}

// tooManyAttempts
$limiter->attempt('tm', 1, 10, $now);
assert_true($limiter->tooManyAttempts('tm', 1, $now), 'tooManyAttempts true after full');

echo "\nAll tests passed.\n";
