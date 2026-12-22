<?php

declare(strict_types=1);

use Illuminate\Http\Client\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\ItemNotFoundException;
use MarcoRieser\StatamicInstagram\InstagramAPI;
use MarcoRieser\StatamicInstagram\Models\Media;
use MarcoRieser\StatamicInstagram\Models\Profile;
use MarcoRieser\StatamicInstagram\ServiceProvider;

covers(InstagramAPI::class, Media::class, Profile::class, ServiceProvider::class);

function api(?string $handle = null): InstagramAPI
{
    $api = new InstagramAPI;

    return $handle ? $api->setHandle($handle) : $api;
}

it('builds cache keys from the prefix and parts', function (): void {
    expect(InstagramAPI::cacheKey('a', 'feed', 12))->toBe('instagram_a_feed_12');
});

it('fetches and caches the feed', function (): void {
    Http::fake(['graph.instagram.com/v22.0/123/media*' => Http::response(['data' => [['id' => 1, 'media_type' => 'IMAGE']]])]);

    expect(api()->feed()->first())->toBeInstanceOf(Media::class)
        ->and(api()->feed())->toHaveCount(1);

    Http::assertSentCount(1);
    Http::assertSent(fn (Request $request): bool => $request['access_token'] === 'token' && $request['limit'] === 12);
});

it('keeps cached models usable after a serialization round trip', function (): void {
    Http::fake([
        'graph.instagram.com/v22.0/123/media*' => Http::response(['data' => [['id' => 1, 'permalink' => 'p', 'timestamp' => '2026-01-02T03:04:05+0000']]]),
        'graph.instagram.com/v22.0/123?*' => Http::response(['id' => 123, 'username' => 'u']),
    ]);

    api()->feed();
    api()->profile();

    $media = api()->feed()->firstOrFail();

    expect($media->permalink)->toBe('p')
        ->and($media->timestamp)->toBeInstanceOf(Carbon::class)
        ->and(api()->profile()->username)->toBe('u');
});

it('allows the models to be unserialized from cache', function (): void {
    expect(config('cache.serializable_classes'))->toContain(Media::class, Profile::class);
});

it('resolves child posts per child request when enabled', function (): void {
    config(['statamic-instagram.include_child_posts' => true]);

    Http::fake([
        'graph.instagram.com/v22.0/123/media*' => Http::response(['data' => [['id' => 1, 'children' => ['data' => [['id' => 2]]]]]]),
        'graph.instagram.com/v22.0/2*' => Http::response(['id' => 2, 'media_type' => 'IMAGE']),
    ]);

    $children = api()->feed()->firstOrFail()->children;

    expect($children)->not->toBeNull()->toHaveCount(1)
        ->and($children?->firstOrFail()->id)->toBe(2);
});

it('drops child posts when disabled', function (): void {
    Http::fake(['graph.instagram.com/v22.0/123/media*' => Http::response(['data' => [['id' => 1, 'children' => ['data' => [['id' => 2]]]]]])]);

    expect(api()->feed()->firstOrFail()->children)->toBeNull();
    Http::assertSentCount(1);
});

it('fetches a single media and serves it from cache afterwards', function (): void {
    Http::fake(['graph.instagram.com/v22.0/55*' => Http::response(['id' => 55, 'caption' => 'c'])]);

    expect(api()->media(55)?->caption)->toBe('c')
        ->and(api()->media(55)?->caption)->toBe('c');

    Http::assertSentCount(1);
});

it('throws a descriptive exception when the api fails', function (): void {
    Http::fake(['*' => Http::response(['error' => ['message' => 'Invalid token']], 400)]);

    api()->feed();
})->throws(RuntimeException::class, 'Could not fetch media list from API. {"message":"Invalid token"}');

it('throws when a media cannot be retrieved', function (): void {
    Http::fake(['*' => Http::response([], 404)]);

    api()->media(5);
})->throws(RuntimeException::class, 'Could not retrieve media with id 5.');

it('uses the first configured account by default', function (): void {
    expect(api()->getAccount()->handle)->toBe('default');
});

it('throws for an unknown handle', function (): void {
    api('nope')->getAccount();
})->throws(ItemNotFoundException::class, 'No Instagram account with the handle "nope"');

it('throws without accounts', function (): void {
    config(['statamic-instagram.accounts' => []]);

    api()->getAccount();
})->throws(ItemNotFoundException::class, 'No instagram accounts specified in config.');

it('looks up and caches the user id via /me for instagram login', function (): void {
    config(['statamic-instagram.accounts' => [['handle' => 'default', 'login_method' => 'instagram', 'access_token' => 't']]]);
    Http::fake(['graph.instagram.com/v22.0/me*' => Http::response(['user_id' => '777'])]);

    expect(api()->getUserId())->toBe('777')
        ->and(api()->getUserId())->toBe('777');

    Http::assertSentCount(1);
});

it('looks up the user id for unified login and requires exactly one account', function (): void {
    config(['statamic-instagram.accounts' => [['handle' => 'default', 'login_method' => 'unified', 'access_token' => 't']]]);
    Http::fake(['graph.facebook.com/v26.0/me/assigned_instagram_accounts*' => Http::response(['data' => [['id' => '1'], ['id' => '2']]])]);

    api()->getUserId();
})->throws(RuntimeException::class, 'Expected one Instagram account for this token, found 2');

it('uses the facebook graph for unified accounts', function (): void {
    Http::fake(['graph.facebook.com/v26.0/456/media*' => Http::response(['data' => []])]);

    api('unified')->feed();

    Http::assertSent(fn (Request $request): bool => str_starts_with($request->url(), 'https://graph.facebook.com/v26.0/456/media'));
});

describe('refreshAccessToken', function (): void {
    it('skips unified accounts', function (): void {
        Http::fake();

        expect(api('unified')->refreshAccessToken())->toBeTrue();
        Http::assertNothingSent();
    });

    it('refreshes once per cache window', function (): void {
        Http::fake(['graph.instagram.com/refresh_access_token*' => Http::response(['access_token' => 'x'])]);

        expect(api()->refreshAccessToken())->toBeTrue()
            ->and(api()->refreshAccessToken())->toBeTrue();

        Http::assertSentCount(1);
    });

    it('skips retries for 15 minutes after a failure', function (): void {
        Http::fake(['*' => Http::response([], 400)]);

        expect(fn (): bool => api()->refreshAccessToken())->toThrow(RuntimeException::class)
            ->and(api()->refreshAccessToken())->toBeFalse();

        Http::assertSentCount(1);
        expect(Cache::has('instagram_default_token_refresh_failed'))->toBeTrue();
    });
});

it('accepts config values that arrive as strings from env()', function (): void {
    config(['statamic-instagram.limit' => '5', 'statamic-instagram.cache.duration' => '60', 'statamic-instagram.include_child_posts' => 'false']);
    Http::fake(['graph.instagram.com/v22.0/123/media*' => Http::response(['data' => []])]);

    api()->feed();

    Http::assertSent(fn (Request $request): bool => $request['limit'] === 5);
});
