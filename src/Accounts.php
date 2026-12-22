<?php

declare(strict_types=1);

namespace MarcoRieser\StatamicInstagram;

use Illuminate\Support\ItemNotFoundException;

/**
 * The accounts from config, keyed by handle. The first one is the default.
 */
final class Accounts
{
    public function get(?string $handle = null): Account
    {
        $accounts = config()->array('statamic-instagram.accounts');

        $handle ??= array_key_first($accounts) ?? throw new ItemNotFoundException('No Instagram accounts specified in config.');
        $account = $accounts[$handle] ?? throw new ItemNotFoundException("No Instagram account with the handle \"$handle\" specified in config.");

        return Account::fromConfig((string) $handle, is_array($account) ? $account : []);
    }
}
