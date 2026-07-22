# About php-rate-limiter

## The problem

Every public API and login form needs throttling (“60 requests per minute”, “5 failed logins per 15 minutes”). Developers:

- Re-copy Redis `INCR`/`EXPIRE` snippets that race under load
- Forget `Retry-After` and `X-RateLimit-*` headers
- Hard-code limits with no pluggable store for multi-server apps
- Block the whole site instead of a single key (`ip`, `user`, `api_key`)

## What this solves

A **fixed-window rate limiter** for PHP that:

1. **`attempt(key, max, window)`** — consumes one hit and returns allow/deny
2. Returns a **`Result`** with remaining count, reset time, and HTTP-ready headers
3. Ships **`ArrayStore`** for single process / tests
4. Defines a **`Store` interface** so you can plug Redis, APCu, or DB for multi-node SaaS

## Who it’s for

API gateways, login throttle, OTP send limits, webhook receivers — plain PHP or any framework.

## Author

Dave · [meetdave.space](https://meetdave.space) · [@meetdavehq](https://github.com/meetdavehq) · Build100
