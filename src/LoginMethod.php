<?php

declare(strict_types=1);

namespace MarcoRieser\StatamicInstagram;

enum LoginMethod: string
{
    case Unified = 'unified';
    case Instagram = 'instagram';

    public function baseUrl(): string
    {
        return match ($this) {
            self::Unified => 'https://graph.facebook.com/v26.0',
            self::Instagram => 'https://graph.instagram.com/v22.0',
        };
    }

    /**
     * Unified login uses system user tokens, which the addon never refreshes.
     */
    public function refreshable(): bool
    {
        return $this === self::Instagram;
    }
}
