<?php

declare(strict_types=1);

use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use MarcoRieser\StatamicInstagram\Account;
use MarcoRieser\StatamicInstagram\ApiData;
use MarcoRieser\StatamicInstagram\Graph\Client;
use MarcoRieser\StatamicInstagram\Graph\RequestFailed;
use MarcoRieser\StatamicInstagram\LoginMethod;

covers(Client::class, RequestFailed::class);

function client(LoginMethod $login = LoginMethod::Instagram): Client
{
    return new Client(new Account('a', 'token', $login));
}

it('fetches a profile from the host of the login method', function (): void {
    Http::fake(['graph.instagram.com/v22.0/123*' => Http::response(['id' => 123, 'username' => 'u'])]);

    expect(client()->profile('123'))->toBe(['id' => 123, 'username' => 'u']);

    Http::assertSent(fn (Request $request): bool => $request['access_token'] === 'token' && str_contains(ApiData::string($request->data(), 'fields') ?? '', 'followers_count'));
});

it('asks for children in the same request and flattens them', function (): void {
    Http::fake(['graph.instagram.com/v22.0/123/media*' => Http::response(['data' => [
        ['id' => 1, 'children' => ['data' => [['id' => 2]]]],
        ['id' => 3],
    ]])]);

    $feed = client()->feed('123', 10);

    expect($feed)->toBe([['children' => [['id' => 2]], 'id' => 1], ['children' => [], 'id' => 3]]);

    Http::assertSentCount(1);
    Http::assertSent(fn (Request $request): bool => str_contains(ApiData::string($request->data(), 'fields') ?? '', 'children{id,') && $request['limit'] === 10);
});

it('follows paging until it has enough posts', function (): void {
    Http::fake([
        'graph.instagram.com/v22.0/123/media*' => Http::response(['data' => [['id' => 1], ['id' => 2]], 'paging' => ['next' => 'https://graph.instagram.com/next-page']]),
        'graph.instagram.com/next-page' => Http::response(['data' => [['id' => 3], ['id' => 4]]]),
    ]);

    expect(array_column(client()->feed('123', 3), 'id'))->toBe([1, 2, 3]);

    Http::assertSentCount(2);
});

it('never asks for more than 100 posts per page', function (): void {
    Http::fake(['graph.instagram.com/v22.0/123/media*' => Http::response(['data' => []])]);

    client()->feed('123', 200);

    Http::assertSent(fn (Request $request): bool => $request['limit'] === 100);
});

it('stops when there is no next page', function (): void {
    Http::fake(['graph.instagram.com/v22.0/123/media*' => Http::response(['data' => [['id' => 1]]])]);

    expect(client()->feed('123', 5))->toHaveCount(1);
    Http::assertSentCount(1);
});

it('fetches a single media', function (): void {
    Http::fake(['graph.instagram.com/v22.0/55*' => Http::response(['id' => 55, 'caption' => 'c'])]);

    expect(client()->media(55))->toBe(['children' => [], 'id' => 55, 'caption' => 'c']);
});

it('looks up the user id via /me for instagram login', function (): void {
    Http::fake(['graph.instagram.com/v22.0/me*' => Http::response(['user_id' => '777'])]);

    expect(client()->userId())->toBe('777');
});

it('fails when /me has no user id', function (): void {
    Http::fake(['graph.instagram.com/v22.0/me*' => Http::response(['x' => 1])]);

    client()->userId();
})->throws(RequestFailed::class, 'Could not fetch user_id from API.');

it('looks up the user id for unified login and requires exactly one account', function (): void {
    Http::fake(['graph.facebook.com/v26.0/me/assigned_instagram_accounts*' => Http::sequence()
        ->push(['data' => [['id' => '9']]])
        ->push(['data' => [['id' => '1'], ['id' => '2']]]),
    ]);

    expect(client(LoginMethod::Unified)->userId())->toBe('9');

    client(LoginMethod::Unified)->userId();
})->throws(UnexpectedValueException::class, 'Expected one Instagram account for this token, found 2');

it('fails when the assigned account has no id', function (): void {
    Http::fake(['graph.facebook.com/*' => Http::response(['data' => [['name' => 'x']]])]);

    client(LoginMethod::Unified)->userId();
})->throws(UnexpectedValueException::class, 'has no id');

it('throws a descriptive exception when the api fails', function (): void {
    Http::fake(['*' => Http::response(['error' => ['message' => 'Invalid token']], 400)]);

    client()->feed('123', 5);
})->throws(RequestFailed::class, 'Could not fetch media list from API. {"message":"Invalid token"}');

it('throws when a response is not json', function (): void {
    Http::fake(['*' => Http::response('nope')]);

    client()->profile('123');
})->throws(RequestFailed::class, 'Could not fetch profile from API.');

it('retries a server error once', function (): void {
    Http::fake(['*' => Http::sequence()->push([], 500)->push(['id' => 1])]);

    expect(client()->profile('1'))->toBe(['id' => 1]);
    Http::assertSentCount(2);
});

it('does not retry a client error', function (): void {
    Http::fake(['*' => Http::response([], 404)]);

    expect(fn (): array => client()->media(5))->toThrow(RequestFailed::class, 'Could not retrieve media with id 5.');
    Http::assertSentCount(1);
});

it('returns the expiry of a refreshed token', function (): void {
    Http::fake(['graph.instagram.com/refresh_access_token*' => Http::response(['access_token' => 'new', 'expires_in' => 5184000])]);

    expect(client()->refreshToken())->toBe(5184000);

    Http::assertSent(fn (Request $request): bool => $request['grant_type'] === 'ig_refresh_token' && $request['access_token'] === 'token');
});

it('fails when the refresh response has no expiry', function (): void {
    Http::fake(['*' => Http::response(['access_token' => 'new'])]);

    client()->refreshToken();
})->throws(RequestFailed::class, 'no expires_in');
