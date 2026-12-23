<?php

declare(strict_types=1);

arch()->preset()->php();

arch()->preset()->security();

arch('the package declares strict types')
    ->expect('MarcoRieser\StatamicInstagram')
    ->toUseStrictTypes();

arch('the package does not depend on test code')
    ->expect('MarcoRieser\StatamicInstagram')
    ->not->toUse(['MarcoRieser\StatamicInstagram\Tests', 'Workbench']);
