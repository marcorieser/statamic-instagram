<?php

declare(strict_types=1);

use MarcoRieser\StatamicInstagram\Account;
use MarcoRieser\StatamicInstagram\LoginMethod;

covers(Account::class);

it('builds an account from config', function (array $data, LoginMethod $login, ?string $userId): void {
    $account = Account::fromConfig('a', ['access_token' => 't'] + $data);

    expect($account->handle)->toBe('a')
        ->and($account->accessToken)->toBe('t')
        ->and($account->loginMethod)->toBe($login)
        ->and($account->userId)->toBe($userId);
})->with([
    'defaults to unified login' => [[], LoginMethod::Unified, null],
    'instagram login with a numeric user id' => [['login' => 'instagram', 'user_id' => 42], LoginMethod::Instagram, '42'],
]);

it('rejects invalid accounts', function (array $data, string $message): void {
    Account::fromConfig('a', $data);
})->with([
    'no token' => [[], 'valid access_token'],
    'bad login' => [['access_token' => 't', 'login' => 'x'], 'invalid login "x"'],
])->throws(InvalidArgumentException::class);
