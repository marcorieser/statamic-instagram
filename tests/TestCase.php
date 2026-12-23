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
        // Serialize like a real store, so cached objects go through unserialize().
        $app['config']->set('cache.stores.array.serialize', true);
        // Laravel 13 default: cached objects are only restored for allow-listed classes (#8).
        $app['config']->set('cache.serializable_classes', false);
        $app['config']->set('statamic-instagram.accounts', [
            ['handle' => 'default', 'login_method' => 'instagram', 'access_token' => 'token', 'user_id' => '123'],
            ['handle' => 'unified', 'login_method' => 'unified', 'access_token' => 'system-token', 'user_id' => '456'],
        ]);
    }
}
