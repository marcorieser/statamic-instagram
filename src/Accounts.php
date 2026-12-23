<?php

declare(strict_types=1);

namespace MarcoRieser\StatamicInstagram;

use Illuminate\Support\ItemNotFoundException;
use InvalidArgumentException;

/**
 * The accounts from config, keyed by handle. The first one is the default.
 */
final class Accounts
{
    public function get(?string $handle = null): Account
    {
        $accounts = config()->array('statamic-instagram.accounts');

        if ($accounts !== [] && array_is_list($accounts)) {
            throw new InvalidArgumentException('The accounts in config must be keyed by handle. Republish the config.');
        }

        $handle ??= array_key_first($accounts) ?? throw new ItemNotFoundException('No Instagram accounts specified in config.');
        $account = $accounts[$handle] ?? throw new ItemNotFoundException("No Instagram account with the handle \"$handle\" specified in config.");

        if (! is_array($account)) {
            throw new InvalidArgumentException("The account \"$handle\" in config must be an array.");
        }

        return Account::fromConfig((string) $handle, $account);
    }
}
