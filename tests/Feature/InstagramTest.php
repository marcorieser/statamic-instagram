<?php

declare(strict_types=1);

use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use MarcoRieser\StatamicInstagram\Instagram;

covers(Instagram::class);

function instagram(): Instagram
{
    return resolve(Instagram::class);
}

it('fetches the feed once and serves it from cache', function (): void {
    Http::fake(['graph.instagram.com/v22.0/123/media*' => Http::response(['data' => [['id' => 1, 'media_type' => 'IMAGE']]])]);

    expect(instagram()->feed())->toHaveCount(1)
        ->and(instagram()->feed()->firstOrFail()->media_type)->toBe('image');

    Http::assertSentCount(1);
    Http::assertSent(fn (Request $request): bool => $request['limit'] === 50);
});

it('caches plain arrays, so no class allow-list is needed (#8)', function (): void {
    Http::fake(['graph.instagram.com/v22.0/123/media*' => Http::response(['data' => [['id' => 1, 'timestamp' => '2026-01-02T03:04:05+0000']]])]);

    instagram()->feed();

    $cached = Cache::get('instagram:default:media');

    expect($cached)->toBeArray()
        ->and(serialize($cached))->not->toContain('O:')
        ->and(instagram()->feed()->firstOrFail()->timestamp?->toIso8601String())->toBe('2026-01-02T03:04:05+00:00');
});

it('returns children from the same request', function (): void {
    Http::fake(['graph.instagram.com/v22.0/123/media*' => Http::response(['data' => [['id' => 1, 'children' => ['data' => [['id' => 2, 'media_type' => 'IMAGE']]]]]])]);

    $children = instagram()->feed()->firstOrFail()->children;

    expect($children)->not->toBeNull()->toHaveCount(1)
        ->and($children?->firstOrFail()->id)->toBe(2);

    Http::assertSentCount(1);
});

it('merges the feeds of several accounts, newest first', function (): void {
    Http::fake([
        'graph.instagram.com/v22.0/123/media*' => Http::response(['data' => [['id' => 1, 'timestamp' => '2026-01-01T00:00:00+0000']]]),
        'graph.facebook.com/v26.0/456/media*' => Http::response(['data' => [['id' => 2, 'timestamp' => '2026-02-01T00:00:00+0000'], ['id' => 3]]]),
    ]);

    expect(instagram()->feed('default', 'unified')->pluck('id')->all())->toBe([2, 1, 3]);
});

it('uses the first account when no handle is given', function (): void {
    Http::fake(['graph.instagram.com/v22.0/123/media*' => Http::response(['data' => []])]);

    instagram()->feed();

    Http::assertSent(fn (Request $request): bool => $request['access_token'] === 'token');
});

it('fetches a profile and serves it from cache afterwards', function (): void {
    Http::fake(['graph.instagram.com/v22.0/123?*' => Http::response(['id' => 123, 'username' => 'u'])]);

    expect(instagram()->profile()->username)->toBe('u')
        ->and(instagram()->profile()->username)->toBe('u');

    Http::assertSentCount(1);
});

it('fetches a single media per account and caches it', function (): void {
    Http::fake([
        'graph.instagram.com/v22.0/55*' => Http::response(['id' => 55, 'caption' => 'a']),
        'graph.facebook.com/v26.0/55*' => Http::response(['id' => 55, 'caption' => 'b']),
    ]);

    expect(instagram()->media(55)->caption)->toBe('a')
        ->and(instagram()->media(55)->caption)->toBe('a')
        ->and(instagram()->media(55, 'unified')->caption)->toBe('b');

    Http::assertSentCount(2);
});

it('looks up the user id once and caches it', function (): void {
    config(['statamic-instagram.accounts' => ['default' => ['login' => 'instagram', 'access_token' => 't']]]);
    Http::fake([
        'graph.instagram.com/v22.0/me*' => Http::response(['user_id' => '777']),
        'graph.instagram.com/v22.0/777/media*' => Http::response(['data' => []]),
        'graph.instagram.com/v22.0/777?*' => Http::response(['id' => 777]),
    ]);

    instagram()->feed();
    instagram()->profile();

    Http::assertSentCount(3);
    Http::assertSent(fn (Request $request): bool => str_contains($request->url(), '/me?'));
});

it('accepts a max_items config value from env()', function (): void {
    config(['statamic-instagram.max_items' => '5']);
    Http::fake(['graph.instagram.com/v22.0/123/media*' => Http::response(['data' => []])]);

    instagram()->feed();

    Http::assertSent(fn (Request $request): bool => $request['limit'] === 5);
});

it('throws on a max_items config value that is not a number', function (): void {
    config(['statamic-instagram.max_items' => 'many']);

    instagram()->feed();
})->throws(UnexpectedValueException::class, 'max_items');

it('serves the stale feed when meta is down', function (): void {
    Http::fake(['graph.instagram.com/v22.0/123/media*' => Http::response(['data' => [['id' => 1]]])]);
    instagram()->feed();

    $this->travel(2)->days();
    Http::fake(['*' => Http::response([], 500)]);

    expect(instagram()->feed())->toHaveCount(1);
});

describe('refreshToken', function (): void {
    it('skips unified accounts', function (): void {
        Http::fake();

        expect(instagram()->refreshToken('unified'))->toBeTrue();
        Http::assertNothingSent();
    });

    it('refreshes once a day', function (): void {
        Http::fake(['graph.instagram.com/refresh_access_token*' => Http::response(['access_token' => 'x', 'expires_in' => 60])]);

        expect(instagram()->refreshToken())->toBeTrue()
            ->and(instagram()->refreshToken())->toBeTrue();

        Http::assertSentCount(1);

        $this->travel(2)->days();

        instagram()->refreshToken();

        Http::assertSentCount(2);
    });

    it('keeps its flags under the configured cache prefix', function (): void {
        config(['statamic-instagram.cache.prefix' => 'custom']);
        Http::fake(['graph.instagram.com/refresh_access_token*' => Http::response(['expires_in' => 60])]);

        instagram()->refreshToken();

        expect(Cache::has('custom:default:token_refreshed'))->toBeTrue();
    });

    it('does not try again for 15 minutes after a failure', function (): void {
        Http::fake(['*' => Http::response([], 400)]);

        expect(fn (): bool => instagram()->refreshToken())->toThrow(RuntimeException::class)
            ->and(instagram()->refreshToken())->toBeFalse();

        Http::assertSentCount(1);
    });
});
