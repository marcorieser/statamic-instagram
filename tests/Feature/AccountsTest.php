<?php

declare(strict_types=1);

use Illuminate\Support\ItemNotFoundException;
use MarcoRieser\StatamicInstagram\Accounts;
use MarcoRieser\StatamicInstagram\LoginMethod;

covers(Accounts::class);

it('uses the first configured account by default', function (): void {
    expect(resolve(Accounts::class)->get()->handle)->toBe('default');
});

it('finds an account by handle', function (): void {
    $account = resolve(Accounts::class)->get('unified');

    expect($account->handle)->toBe('unified')
        ->and($account->loginMethod)->toBe(LoginMethod::Unified);
});

it('throws for an unknown handle', function (): void {
    resolve(Accounts::class)->get('nope');
})->throws(ItemNotFoundException::class, 'No Instagram account with the handle "nope"');

it('throws without accounts', function (): void {
    config(['statamic-instagram.accounts' => []]);

    resolve(Accounts::class)->get();
})->throws(ItemNotFoundException::class, 'No Instagram accounts specified in config.');

it('throws for an account that is not an array', function (): void {
    config(['statamic-instagram.accounts' => ['a' => 'token']]);

    resolve(Accounts::class)->get('a');
})->throws(InvalidArgumentException::class, 'must be an array');

it('rejects a config that is not keyed by handle', function (): void {
    config(['statamic-instagram.accounts' => [['handle' => 'a', 'access_token' => 't']]]);

    resolve(Accounts::class)->get();
})->throws(InvalidArgumentException::class, 'keyed by handle');
