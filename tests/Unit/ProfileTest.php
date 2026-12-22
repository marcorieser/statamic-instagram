<?php

declare(strict_types=1);

use MarcoRieser\StatamicInstagram\Models\Profile;

covers(Profile::class);

it('casts counts and drops null values', function (): void {
    $profile = Profile::fromApiData(['id' => 1, 'followers_count' => '10', 'follows_count' => 0, 'username' => 'u']);

    expect($profile->followers_count)->toBe(10)
        ->and($profile->follows_count)->toBe(0)
        ->and($profile->values())->toBe(['followers_count' => 10, 'follows_count' => 0, 'id' => 1, 'username' => 'u']);
});
