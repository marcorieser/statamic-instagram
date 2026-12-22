<?php

declare(strict_types=1);

namespace MarcoRieser\StatamicInstagram;

use InvalidArgumentException;

final readonly class Account
{
    public function __construct(
        public string $handle,
        public string $accessToken,
        public LoginMethod $loginMethod = LoginMethod::Unified,
        public ?string $userId = null,
    ) {}

    /**
     * @param  array<array-key, mixed>  $data
     */
    public static function fromConfig(string $handle, array $data): self
    {
        $accessToken = ApiData::string($data, 'access_token') ?: throw new InvalidArgumentException("The account \"$handle\" doesn't have a valid access_token.");
        $login = ApiData::string($data, 'login') ?? LoginMethod::Unified->value;

        return new self(
            $handle,
            $accessToken,
            LoginMethod::tryFrom($login) ?? throw new InvalidArgumentException("The account \"$handle\" has an invalid login \"$login\". Use \"unified\" or \"instagram\"."),
            ApiData::string($data, 'user_id') ?: null,
        );
    }
}
