<?php

require_once dirname(__DIR__) . '/src/Store.php';
require_once dirname(__DIR__) . '/src/ArrayStore.php';
require_once dirname(__DIR__) . '/src/Result.php';
require_once dirname(__DIR__) . '/src/RateLimiter.php';

use Meetdavehq\RateLimit\RateLimiter;

$limiter = new RateLimiter();
$ip = '203.0.113.10';
$key = 'api:' . $ip;

// 5 requests per minute
for ($i = 1; $i <= 6; $i++) {
    $result = $limiter->attempt($key, maxAttempts: 5, decaySeconds: 60);
    if ($result->allowed) {
        echo "Request {$i}: OK (remaining {$result->remaining})\n";
    } else {
        echo "Request {$i}: 429 Too Many Requests — retry in {$result->retryAfter}s\n";
        foreach ($result->headers() as $name => $value) {
            echo "  {$name}: {$value}\n";
        }
    }
}
