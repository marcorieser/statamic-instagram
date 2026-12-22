<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Exceptions;
use Illuminate\Support\Facades\Http;
use MarcoRieser\StatamicInstagram\Tags\Instagram;
use Statamic\Facades\Antlers;

covers(Instagram::class);

/**
 * @param  array<string, mixed>  $routes
 */
function fakeGraph(array $routes): void
{
    Http::fake(['graph.instagram.com/refresh_access_token*' => Http::response(['expires_in' => 60])] + $routes);
}

function render(string $template): string
{
    return trim((string) Antlers::parse($template, [], true));
}

it('renders the feed with the default limit', function (): void {
    config(['statamic-instagram.limit' => 2]);
    fakeGraph(['graph.instagram.com/v22.0/123/media*' => Http::response(['data' => [['id' => 1], ['id' => 2], ['id' => 3]]])]);

    expect(render('{{ instagram:feed }}{{ id }},{{ /instagram:feed }}'))->toBe('1,2,');
});

it('renders the feed with a limit and handle parameter', function (): void {
    fakeGraph(['graph.facebook.com/v26.0/456/media*' => Http::response(['data' => [['id' => 1], ['id' => 2], ['id' => 3]]])]);

    expect(render('{{ instagram:feed limit="1" handle="unified" }}{{ id }}{{ /instagram:feed }}'))->toBe('1');
});

it('renders the profile', function (): void {
    fakeGraph(['graph.instagram.com/v22.0/123?*' => Http::response(['id' => 123, 'username' => 'rick'])]);

    expect(render('{{ instagram:profile }}{{ username }}{{ /instagram:profile }}'))->toBe('rick');
});

it('renders a single media', function (): void {
    fakeGraph(['graph.instagram.com/v22.0/55*' => Http::response(['id' => 55, 'caption' => 'hi'])]);

    expect(render('{{ instagram:media id="55" }}{{ caption }}{{ /instagram:media }}'))->toBe('hi');
});

it('renders the feed even when the token refresh fails', function (): void {
    Exceptions::fake();
    config(['app.debug' => false]);
    Http::fake([
        'graph.instagram.com/refresh_access_token*' => Http::response([], 400),
        'graph.instagram.com/v22.0/123/media*' => Http::response(['data' => [['id' => 1]]]),
    ]);

    expect(render('{{ instagram:feed }}{{ id }}{{ /instagram:feed }}'))->toBe('1');

    Exceptions::assertReportedCount(1);
});

it('reports a failure and renders nothing outside debug mode', function (): void {
    Exceptions::fake();
    config(['app.debug' => false]);
    Http::fake(['*' => Http::response([], 500)]);

    expect(render('{{ instagram:feed }}{{ id }}{{ /instagram:feed }}'))->toBeEmpty()
        ->and(render('{{ instagram:media id="5" }}{{ id }}{{ /instagram:media }}'))->toBeEmpty()
        ->and(render('{{ instagram:media }}{{ id }}{{ /instagram:media }}'))->toBeEmpty();

    Exceptions::assertReportedCount(4);
});

it('rethrows a failure in debug mode', function (): void {
    config(['app.debug' => true]);
    app()->detectEnvironment(fn (): string => 'local');
    fakeGraph(['*' => Http::response([], 500)]);

    render('{{ instagram:profile }}{{ id }}{{ /instagram:profile }}');
})->throws(RuntimeException::class, 'Could not fetch profile from API.');
