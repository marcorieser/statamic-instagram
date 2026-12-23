<?php

declare(strict_types=1);

namespace MarcoRieser\StatamicInstagram\Tests;

use MarcoRieser\StatamicInstagram\ServiceProvider;
use Override;
use Statamic\Testing\AddonTestCase;

abstract class TestCase extends AddonTestCase
{
    #[Override]
    protected string $addonServiceProvider = ServiceProvider::class;

    #[Override]
    protected function resolveApplicationConfiguration($app): void
    {
        parent::resolveApplicationConfiguration($app);

        $app['config']->set('cache.default', 'array');
        // Serialize like a real store, and restore no objects like Laravel 13 does by default (#8).
        // The addon only caches arrays, so nothing may need an allow-list.
        $app['config']->set('cache.stores.array.serialize', true);
        $app['config']->set('cache.serializable_classes', false);
        $app['config']->set('statamic-instagram.accounts', [
            'default' => ['login' => 'instagram', 'access_token' => 'token', 'user_id' => '123'],
            'unified' => ['login' => 'unified', 'access_token' => 'system-token', 'user_id' => '456'],
        ]);
    }
}
