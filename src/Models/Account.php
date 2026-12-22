<?php

declare(strict_types=1);

namespace MarcoRieser\StatamicInstagram\Models;

use InvalidArgumentException;
use MarcoRieser\StatamicInstagram\ApiData;

class Account
{
    public function __construct(
        public string $handle,
        public string $accessToken,
        public string $loginMethod = 'unified',
        public ?string $userId = null,
    ) {}

    /**
     * @param  array<array-key, mixed>  $data
     */
    public static function fromConfig(array $data): self
    {
        $handle = ApiData::string($data, 'handle') ?: throw new InvalidArgumentException("The account doesn't have a valid handle");
        $accessToken = ApiData::string($data, 'access_token') ?: throw new InvalidArgumentException("The account doesn't have a valid access_token");

        $loginMethod = ApiData::string($data, 'login_method') ?? 'unified';

        if (! in_array($loginMethod, ['instagram', 'unified'], true)) {
            throw new InvalidArgumentException("The account has an invalid login_method \"$loginMethod\". Use \"instagram\" or \"unified\".");
        }

        return new self($handle, $accessToken, $loginMethod, ApiData::string($data, 'user_id') ?: null);
    }

    public function usesUnifiedLogin(): bool
    {
        return $this->loginMethod === 'unified';
    }
}
