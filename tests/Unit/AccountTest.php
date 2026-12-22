<?php

declare(strict_types=1);

use MarcoRieser\StatamicInstagram\Account;
use MarcoRieser\StatamicInstagram\LoginMethod;

covers(Account::class);

it('builds an account from config, defaulting to unified login', function (): void {
    $account = Account::fromConfig('a', ['access_token' => 't']);

    expect($account->handle)->toBe('a')
        ->and($account->accessToken)->toBe('t')
        ->and($account->loginMethod)->toBe(LoginMethod::Unified)
        ->and($account->userId)->toBeNull();
});

it('reads the login method and casts the user id to a string', function (): void {
    $account = Account::fromConfig('a', ['access_token' => 't', 'login' => 'instagram', 'user_id' => 42]);

    expect($account->loginMethod)->toBe(LoginMethod::Instagram)
        ->and($account->userId)->toBe('42');
});

it('rejects invalid accounts', function (array $data, string $message): void {
    Account::fromConfig('a', $data);
})->with([
    'no token' => [[], 'valid access_token'],
    'bad login' => [['access_token' => 't', 'login' => 'x'], 'invalid login "x"'],
])->throws(InvalidArgumentException::class);
