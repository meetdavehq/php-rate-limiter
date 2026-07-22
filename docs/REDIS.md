# Redis store

`ArrayStore` is for single-process apps and tests. Multi-server APIs should implement `Meetdavehq\RateLimit\Store` with Redis `INCR` + `EXPIRE` (see README sketch).

Ensure the same key prefix across workers so counters are shared.
