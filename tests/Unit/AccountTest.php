<?php

declare(strict_types=1);

use MarcoRieser\StatamicInstagram\Models\Account;

covers(Account::class);

it('builds an account from config, defaulting to unified login', function (): void {
    $account = Account::fromConfig(['handle' => 'a', 'access_token' => 't']);

    expect($account->handle)->toBe('a')
        ->and($account->accessToken)->toBe('t')
        ->and($account->loginMethod)->toBe('unified')
        ->and($account->userId)->toBeNull()
        ->and($account->usesUnifiedLogin())->toBeTrue();
});

it('casts the user id to a string and detects unified login', function (): void {
    $account = Account::fromConfig(['handle' => 'a', 'access_token' => 't', 'login_method' => 'unified', 'user_id' => 42]);

    expect($account->userId)->toBe('42')
        ->and($account->usesUnifiedLogin())->toBeTrue();
});

it('rejects invalid accounts', function (array $data, string $message): void {
    Account::fromConfig($data);
})->with([
    'no handle' => [['access_token' => 't'], "The account doesn't have a valid handle"],
    'no token' => [['handle' => 'a'], "The account doesn't have a valid access_token"],
    'bad login method' => [['handle' => 'a', 'access_token' => 't', 'login_method' => 'x'], 'invalid login_method'],
])->throws(InvalidArgumentException::class);
