<?php

declare(strict_types=1);

use MarcoRieser\StatamicInstagram\LoginMethod;

covers(LoginMethod::class);

it('maps each login method to its graph host and version', function (): void {
    expect(LoginMethod::Unified->baseUrl())->toBe('https://graph.facebook.com/v26.0')
        ->and(LoginMethod::Instagram->baseUrl())->toBe('https://graph.instagram.com/v22.0');
});

it('refreshes only instagram login tokens', function (): void {
    expect(LoginMethod::Instagram->refreshable())->toBeTrue()
        ->and(LoginMethod::Unified->refreshable())->toBeFalse();
});
