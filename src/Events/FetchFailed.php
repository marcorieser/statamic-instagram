<?php

declare(strict_types=1);

namespace MarcoRieser\StatamicInstagram\Events;

use Throwable;

/**
 * Dispatched when a refetch fails and the last good copy is served instead.
 */
final readonly class FetchFailed
{
    public function __construct(
        public string $key,
        public Throwable $exception,
    ) {}
}
