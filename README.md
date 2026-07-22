# meetdavehq/php-rate-limiter

[![License: MIT](https://img.shields.io/badge/license-MIT-green.svg)](LICENSE)
[![PHP](https://img.shields.io/badge/PHP-%3E%3D8.1-777BB4?logo=php&logoColor=white)](#)
[![Packagist](https://img.shields.io/badge/packagist-meetdavehq%2Fphp--rate--limiter-orange)](#-installation)
[![Build100](https://img.shields.io/badge/Build100-%2333-blue)](#)
[![Portfolio](https://img.shields.io/badge/portfolio-meetdave.space-purple)](https://meetdave.space)
[![GitHub](https://img.shields.io/badge/GitHub-meetdavehq-181717?logo=github)](https://github.com/meetdavehq)

> **PHP package:** fixed-window rate limiter for APIs and login throttling. Plain PHP today; plug Redis in via `Store`.

---

## About

| | |
|---|---|
| **Problem** | APIs and logins need per-key throttles. Teams paste Redis `INCR` snippets, skip `Retry-After` / `X-RateLimit-*` headers, or block everything instead of one key. |
| **Solution** | `attempt(key, max, window)` returns allow/deny plus remaining count, reset time, and HTTP headers. `ArrayStore` for single process; `Store` interface for Redis/multi-node. |
| **Full write-up** | [ABOUT.md](ABOUT.md) |

**Sources:** [Redis rate limiting](https://stackoverflow.com/questions/13175050/how-to-implement-rate-limiting-using-redis) · [PHP rate limiting](https://stackoverflow.com/questions/4257678/php-rate-limiting-client)

## Installation

### Composer

```bash
composer require meetdavehq/php-rate-limiter
```

From GitHub (before Packagist):

```bash
composer config repositories.meetdavehq/php-rate-limiter vcs https://github.com/meetdavehq/php-rate-limiter
composer require meetdavehq/php-rate-limiter:dev-main
```

**Requirements:** PHP ≥ 8.1

## Usage

```php
use Meetdavehq\RateLimit\RateLimiter;

$limiter = new RateLimiter(); // ArrayStore by default (single process)

$key = 'api:user:' . $userId;
$result = $limiter->attempt($key, maxAttempts: 60, decaySeconds: 60);

if (!$result->allowed) {
    http_response_code(429);
    foreach ($result->headers() as $name => $value) {
        header("{$name}: {$value}");
    }
    exit('Too Many Requests');
}

// $result->remaining, $result->resetAt, $result->retryAfter
```

### Login throttle

```php
$key = 'login:' . $email . ':' . $ip;
$result = $limiter->attempt($key, maxAttempts: 5, decaySeconds: 15 * 60);
if (!$result->allowed) {
    // lockout message with $result->retryAfter seconds
}
```

### Custom store (Redis sketch)

```php
use Meetdavehq\RateLimit\Store;
use Meetdavehq\RateLimit\RateLimiter;

final class RedisStore implements Store
{
    public function __construct(private \Redis $redis) {}

    public function hit(string $key, int $decaySeconds, int $now): array
    {
        $full = 'rl:' . $key;
        $hits = (int) $this->redis->incr($full);
        if ($hits === 1) {
            $this->redis->expire($full, $decaySeconds);
        }
        $ttl = (int) $this->redis->ttl($full);
        if ($ttl < 0) {
            $ttl = $decaySeconds;
            $this->redis->expire($full, $decaySeconds);
        }
        return ['hits' => $hits, 'reset_at' => $now + max(1, $ttl)];
    }

    public function get(string $key, int $now): ?array
    {
        $full = 'rl:' . $key;
        if (!$this->redis->exists($full)) {
            return null;
        }
        $hits = (int) $this->redis->get($full);
        $ttl = (int) $this->redis->ttl($full);
        return ['hits' => $hits, 'reset_at' => $now + max(0, $ttl)];
    }

    public function clear(string $key): void
    {
        $this->redis->del('rl:' . $key);
    }
}

$limiter = new RateLimiter(new RedisStore($redis));
```

## API

| Method | Description |
|---|---|
| `attempt(key, maxAttempts, decaySeconds, ?now)` | Consume 1 hit → `Result` |
| `status(key, maxAttempts, ?now)` | Peek without consuming |
| `tooManyAttempts(key, maxAttempts, ?now)` | Bool helper |
| `clear(key)` | Reset bucket |
| `Result::headers()` | `X-RateLimit-*` + `Retry-After` |

## Author

Built by **Dave** ([@meetdavehq](https://github.com/meetdavehq)) as part of the Build100 challenge.

- Portfolio: [meetdave.space](https://meetdave.space)
- GitHub: [github.com/meetdavehq](https://github.com/meetdavehq)
- Email: olumefundavid@gmail.com

## License

MIT

---

**Build100 · PHP package** · v1.0.0  
[meetdave.space](https://meetdave.space) · [@meetdavehq](https://github.com/meetdavehq)
