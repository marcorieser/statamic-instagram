<?php

declare(strict_types=1);

namespace MarcoRieser\StatamicInstagram\Models;

use Illuminate\Support\Arr;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Str;
use InvalidArgumentException;
use MarcoRieser\StatamicInstagram\ApiData;
use Statamic\Contracts\Data\Augmentable;
use Statamic\Data\HasAugmentedData;

final readonly class Media implements Augmentable
{
    use HasAugmentedData;

    public function __construct(
        public int $id,
        public ?string $caption = null,
        public ?int $comments_count = null,
        public ?bool $is_shared_to_feed = null,
        public ?int $like_count = null,
        public ?string $media_product_type = null,
        public ?string $media_type = null,
        public ?string $media_url = null,
        public ?string $permalink = null,
        public ?string $thumbnail_url = null,
        public ?Carbon $timestamp = null,
        public ?string $username = null,
        /** @var Collection<int, Media>|null */
        public ?Collection $children = null,
    ) {}

    /**
     * @param  array<array-key, mixed>  $media
     */
    public static function fromArray(array $media): self
    {
        $id = ApiData::int($media, 'id') ?? throw new InvalidArgumentException('The media data has no valid id.');
        $mediaProductType = ApiData::string($media, 'media_product_type');
        $mediaType = ApiData::string($media, 'media_type');
        $timestamp = ApiData::string($media, 'timestamp');
        $children = ApiData::records(Arr::get($media, 'children'));

        return new self(
            $id,
            ApiData::string($media, 'caption'),
            ApiData::int($media, 'comments_count'),
            ApiData::bool($media, 'is_shared_to_feed'),
            ApiData::int($media, 'like_count'),
            $mediaProductType === null ? null : Str::lower($mediaProductType),
            $mediaType === null ? null : Str::lower($mediaType),
            ApiData::string($media, 'media_url'),
            ApiData::string($media, 'permalink'),
            ApiData::string($media, 'thumbnail_url'),
            $timestamp ? Date::parse($timestamp) : null,
            ApiData::string($media, 'username'),
            $children === [] ? null : collect($children)->map(self::fromArray(...)),
        );
    }

    /**
     * @return array<string, mixed>
     */
    public function values(): array
    {
        return collect([
            'id' => $this->id,
            'caption' => $this->caption,
            'comments_count' => $this->comments_count,
            'is_shared_to_feed' => $this->is_shared_to_feed,
            'like_count' => $this->like_count,
            'media_product_type' => $this->media_product_type,
            'media_type' => $this->media_type,
            'media_url' => $this->media_url,
            'permalink' => $this->permalink,
            'thumbnail_url' => $this->thumbnail_url,
            'timestamp' => $this->timestamp,
            'username' => $this->username,
            'children' => $this->children,
        ])
            ->filter(fn (mixed $value): bool => $value !== null)
            ->sortKeys()
            ->all();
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
            'caption' => $this->caption,
            'comments_count' => $this->comments_count,
            'is_shared_to_feed' => $this->is_shared_to_feed,
            'like_count' => $this->like_count,
            'media_product_type' => $this->media_product_type,
            'media_type' => $this->media_type,
            'media_url' => $this->media_url,
            'permalink' => $this->permalink,
            'thumbnail_url' => $this->thumbnail_url,
            'timestamp' => $this->timestamp?->toIso8601String(),
            'username' => $this->username,
            'children' => $this->children?->map(fn (self $child): array => $child->toArray())->all(),
        ];
    }
}
