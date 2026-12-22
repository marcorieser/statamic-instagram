<?php

declare(strict_types=1);

namespace MarcoRieser\StatamicInstagram\Models;

use InvalidArgumentException;
use MarcoRieser\StatamicInstagram\ApiData;
use Statamic\Contracts\Data\Augmentable;
use Statamic\Data\HasAugmentedData;

final readonly class Profile implements Augmentable
{
    use HasAugmentedData;

    public function __construct(
        public int $id,
        public ?int $followers_count,
        public ?int $follows_count,
        public ?int $media_count,
        public ?string $biography,
        public ?string $name,
        public ?string $profile_picture_url,
        public ?string $username,
        public ?string $website,
    ) {}

    /**
     * @param  array<array-key, mixed>  $profile
     */
    public static function fromArray(array $profile): self
    {
        return new self(
            ApiData::int($profile, 'id') ?? throw new InvalidArgumentException('The profile data has no valid id.'),
            ApiData::int($profile, 'followers_count'),
            ApiData::int($profile, 'follows_count'),
            ApiData::int($profile, 'media_count'),
            ApiData::string($profile, 'biography'),
            ApiData::string($profile, 'name'),
            ApiData::string($profile, 'profile_picture_url'),
            ApiData::string($profile, 'username'),
            ApiData::string($profile, 'website'),
        );
    }

    /**
     * Plain data that can be cached and restored with fromArray().
     *
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'followers_count' => $this->followers_count,
            'follows_count' => $this->follows_count,
            'media_count' => $this->media_count,
            'biography' => $this->biography,
            'name' => $this->name,
            'profile_picture_url' => $this->profile_picture_url,
            'username' => $this->username,
            'website' => $this->website,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function values(): array
    {
        return collect([
            'id' => $this->id,
            'followers_count' => $this->followers_count,
            'follows_count' => $this->follows_count,
            'media_count' => $this->media_count,
            'biography' => $this->biography,
            'name' => $this->name,
            'profile_picture_url' => $this->profile_picture_url,
            'username' => $this->username,
            'website' => $this->website,
        ])
            ->filter(fn (mixed $value): bool => $value !== null)
            ->sortKeys()
            ->all();
    }
}
