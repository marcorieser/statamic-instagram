<?php

declare(strict_types=1);

namespace MarcoRieser\StatamicInstagram\Cache;

use Closure;
use Illuminate\Support\Facades\Cache;
use MarcoRieser\StatamicInstagram\ApiData;
use MarcoRieser\StatamicInstagram\Events\FetchFailed;
use Throwable;
use UnexpectedValueException;

/**
 * Caches plain arrays and serves the last good copy when a refetch fails.
 */
final class Store
{
    private const int BACKOFF_SECONDS = 300;

    /**
     * @param  Closure(): array<array-key, mixed>  $fetch
     * @return array<array-key, mixed>
     */
    public function remember(Closure $fetch, string ...$parts): array
    {
        $key = implode(':', [$this->setting('cache.prefix'), ...$parts]);
        $ttl = $this->seconds('cache.ttl');
        $entry = $this->read($key);

        if ($entry !== null && $entry['fetched_at'] > now()->getTimestamp() - $ttl) {
            return $entry['data'];
        }

        $backoff = "$key:backoff";

        if ($entry !== null && Cache::has($backoff)) {
            return $entry['data'];
        }

        try {
            $data = $fetch();
        } catch (Throwable $e) {
            if ($entry === null) {
                throw $e;
            }

            Cache::put($backoff, true, self::BACKOFF_SECONDS);
            event(new FetchFailed($key, $e));

            return $entry['data'];
        }

        Cache::put($key, ['fetched_at' => now()->getTimestamp(), 'data' => $data], $this->seconds('cache.stale_ttl'));

        return $data;
    }

    /**
     * @return array{fetched_at: int, data: array<array-key, mixed>}|null
     */
    private function read(string $key): ?array
    {
        $entry = Cache::get($key);

        if (! is_array($entry)) {
            return null;
        }

        $fetchedAt = ApiData::int($entry, 'fetched_at');
        $data = $entry['data'] ?? null;

        return $fetchedAt !== null && is_array($data) ? ['fetched_at' => $fetchedAt, 'data' => $data] : null;
    }

    private function seconds(string $key): int
    {
        return ApiData::int(config()->array('statamic-instagram'), $key) ?? throw new UnexpectedValueException("The config value \"statamic-instagram.$key\" must be a number of seconds.");
    }

    private function setting(string $key): string
    {
        return ApiData::string(config()->array('statamic-instagram'), $key) ?: throw new UnexpectedValueException("The config value \"statamic-instagram.$key\" is missing.");
    }
}
