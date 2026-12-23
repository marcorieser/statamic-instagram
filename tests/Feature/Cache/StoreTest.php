<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Exceptions;
use MarcoRieser\StatamicInstagram\Cache\Store;
use MarcoRieser\StatamicInstagram\Events\FetchFailed;

covers(Store::class, FetchFailed::class);

it('caches the fetched array until the ttl is over', function (): void {
    $calls = 0;
    $fetch = function () use (&$calls): array {
        $calls++;

        return ['n' => $calls];
    };

    expect(resolve(Store::class)->remember($fetch, 'a', 'media'))->toBe(['n' => 1])
        ->and(resolve(Store::class)->remember($fetch, 'a', 'media'))->toBe(['n' => 1]);

    $this->travel(2)->days();

    expect(resolve(Store::class)->remember($fetch, 'a', 'media'))->toBe(['n' => 2]);
});

it('stores only arrays under a prefixed key', function (): void {
    resolve(Store::class)->remember(fn (): array => ['x' => 1], 'a', 'media');

    expect(Cache::get('instagram:a:media'))->toBe(['fetched_at' => now()->getTimestamp(), 'data' => ['x' => 1]]);
});

it('serves the last good copy when a refetch fails, and backs off', function (): void {
    Event::fake([FetchFailed::class]);
    $store = resolve(Store::class);
    $store->remember(fn (): array => ['x' => 1], 'a', 'media');

    $this->travel(2)->days();

    $failing = function (): array {
        throw new RuntimeException('down');
    };

    expect($store->remember($failing, 'a', 'media'))->toBe(['x' => 1]);
    Event::assertDispatched(fn (FetchFailed $event): bool => $event->key === 'instagram:a:media' && $event->exception->getMessage() === 'down');

    $calls = 0;

    expect($store->remember(function () use (&$calls): array {
        $calls++;

        return [];
    }, 'a', 'media'))->toBe(['x' => 1])
        ->and($calls)->toBe(0);

    $this->travel(10)->minutes();

    expect($store->remember(fn (): array => ['x' => 2], 'a', 'media'))->toBe(['x' => 2]);
});

it('rethrows when there is no copy to serve', function (): void {
    resolve(Store::class)->remember(fn (): array => throw new RuntimeException('down'), 'a', 'media');
})->throws(RuntimeException::class, 'down');

it('drops the copy after the stale ttl', function (): void {
    $store = resolve(Store::class);
    $store->remember(fn (): array => ['x' => 1], 'a', 'media');

    $this->travel(8)->days();

    $store->remember(fn (): array => throw new RuntimeException('down'), 'a', 'media');
})->throws(RuntimeException::class, 'down');

it('ignores a cached value that has the wrong shape', function (): void {
    Cache::put('instagram:a:media', 'garbage');

    expect(resolve(Store::class)->remember(fn (): array => ['x' => 1], 'a', 'media'))->toBe(['x' => 1]);
});

it('reads string config values from env()', function (): void {
    config(['statamic-instagram.cache.ttl' => '60', 'statamic-instagram.cache.stale_ttl' => '120']);

    expect(resolve(Store::class)->remember(fn (): array => ['x' => 1], 'a', 'media'))->toBe(['x' => 1]);
});

it('throws on a config value that is not a number of seconds', function (): void {
    config(['statamic-instagram.cache.ttl' => 'one day']);

    resolve(Store::class)->remember(fn (): array => [], 'a');
})->throws(UnexpectedValueException::class, 'statamic-instagram.cache.ttl');

it('throws on a missing prefix', function (): void {
    config(['statamic-instagram.cache.prefix' => null]);

    resolve(Store::class)->remember(fn (): array => [], 'a');
})->throws(UnexpectedValueException::class, 'statamic-instagram.cache.prefix');

it('keeps the copy for at least the ttl, even with a shorter stale ttl', function (): void {
    config(['statamic-instagram.cache.stale_ttl' => 60]);
    $store = resolve(Store::class);
    $store->remember(fn (): array => ['x' => 1], 'a');

    $this->travel(2)->hours();

    expect($store->remember(fn (): array => ['x' => 2], 'a'))->toBe(['x' => 1]);
});

it('reports the failure it recovers from', function (): void {
    Exceptions::fake();
    $store = resolve(Store::class);
    $store->remember(fn (): array => ['x' => 1], 'a');

    $this->travel(2)->days();
    $store->remember(fn (): array => throw new RuntimeException('down'), 'a');

    Exceptions::assertReported(fn (RuntimeException $e): bool => $e->getMessage() === 'down');
});
