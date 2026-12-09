<?php

namespace App\Infrastructure\External\FootballData;

use App\Domain\Ports\RateLimiterInterface;
use Illuminate\Contracts\Cache\LockProvider;
use Illuminate\Contracts\Cache\Repository as CacheRepository;

class RedisFootballDataRateLimiter implements RateLimiterInterface
{
    public function __construct(
        private readonly CacheRepository $cache,
    ) {}

    /**
     * @return array{allowed: bool, remaining: int, retry_after: int}
     */
    public function attempt(string $key, int $maxAttempts = 10, int $decaySeconds = 60): array
    {
        return $this->withLock($key, function () use ($key, $maxAttempts, $decaySeconds): array {
            $now = now()->getTimestamp();
            $entry = $this->readValidEntry($key, $now);

            if ($entry === null) {
                $expiresAt = $now + $decaySeconds;
                $this->cache->put($key, ['count' => 1, 'expires_at' => $expiresAt], $decaySeconds);

                return [
                    'allowed' => true,
                    'remaining' => max(0, $maxAttempts - 1),
                    'retry_after' => 0,
                ];
            }

            if ($entry['count'] >= $maxAttempts) {
                return [
                    'allowed' => false,
                    'remaining' => 0,
                    'retry_after' => max(1, $entry['expires_at'] - $now),
                ];
            }

            $newCount = $entry['count'] + 1;
            $ttl = max(1, $entry['expires_at'] - $now);
            $this->cache->put($key, ['count' => $newCount, 'expires_at' => $entry['expires_at']], $ttl);

            return [
                'allowed' => true,
                'remaining' => max(0, $maxAttempts - $newCount),
                'retry_after' => 0,
            ];
        });
    }

    public function remaining(string $key, int $maxAttempts = 10): int
    {
        $entry = $this->readValidEntry($key, now()->getTimestamp());

        if ($entry === null) {
            return $maxAttempts;
        }

        return max(0, $maxAttempts - $entry['count']);
    }

    public function retryAfter(string $key): int
    {
        $now = now()->getTimestamp();
        $entry = $this->readValidEntry($key, $now);

        if ($entry === null) {
            return 0;
        }

        return max(1, $entry['expires_at'] - $now);
    }

    public function reset(string $key): void
    {
        $this->cache->forget($key);
    }

    /**
     * @return array{count: int, expires_at: int}|null
     */
    private function readValidEntry(string $key, int $now): ?array
    {
        $entry = $this->cache->get($key);

        if (! is_array($entry) || ! isset($entry['count'], $entry['expires_at'])) {
            return null;
        }

        if ((int) $entry['expires_at'] <= $now) {
            $this->cache->forget($key);

            return null;
        }

        return [
            'count' => (int) $entry['count'],
            'expires_at' => (int) $entry['expires_at'],
        ];
    }

    /**
     * @template T
     *
     * @param  callable(): T  $callback
     * @return T
     */
    private function withLock(string $key, callable $callback): mixed
    {
        $store = $this->cache->getStore();

        if ($store instanceof LockProvider) {
            return $store->lock("lock:{$key}", 5)->block(5, $callback);
        }

        return $callback();
    }
}
