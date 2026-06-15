<?php

namespace App\Support;

use Illuminate\Support\Facades\Cache;
use Illuminate\Contracts\Cache\Repository as CacheRepository;

/**
 * Thin wrapper around Laravel's cache that:
 *   - resolves the active store from CACHE_STORE (the experimental variable),
 *   - centralises explicit cache KEYS and TTLs (no implicit/auto caching),
 *   - exposes a remember() that all repositories use uniformly so every
 *     cache driver is exercised through the identical code path.
 *
 * Supported stores: redis | memcached | file | octane
 */
class CacheManagerService
{
    public function store(): CacheRepository
    {
        // config('cache.default') is bound to CACHE_STORE in config/cache.php.
        return Cache::store(config('cache.default'));
    }

    public function driverName(): string
    {
        return (string) config('cache.default');
    }

    /** Remember a value under an explicit key + TTL (seconds). */
    public function remember(string $key, int $ttlSeconds, \Closure $callback): mixed
    {
        return $this->store()->remember($key, $ttlSeconds, $callback);
    }

    public function forget(string $key): void
    {
        $this->store()->forget($key);
    }

    public function flush(): void
    {
        $this->store()->flush();
    }

    // ---- Explicit key builders (single source of truth for cache keys) ----

    public static function patientKey(int $id): string
    {
        return "patient:{$id}:detail";
    }

    public static function patientHistoryKey(int $id, int $limit): string
    {
        return "patient:{$id}:history:{$limit}";
    }

    public static function doctorScheduleKey(int $id): string
    {
        return "doctor:{$id}:schedule7d";
    }

    public static function queueTodayKey(): string
    {
        return 'queue:today:' . now()->format('Y-m-d');
    }
}
