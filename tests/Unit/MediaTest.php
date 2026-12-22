<?php

declare(strict_types=1);

use Illuminate\Support\Carbon;
use MarcoRieser\StatamicInstagram\Models\Media;

covers(Media::class);

it('casts api data', function (): void {
    $media = Media::fromApiData([
        'id' => 1,
        'caption' => 'Hello',
        'comments_count' => '3',
        'like_count' => '7',
        'is_shared_to_feed' => 1,
        'media_product_type' => 'FEED',
        'media_type' => 'CAROUSEL_ALBUM',
        'timestamp' => '2026-01-02T03:04:05+0000',
        'children' => [['id' => 2, 'media_type' => 'IMAGE']],
    ]);

    expect($media->comments_count)->toBe(3)
        ->and($media->like_count)->toBe(7)
        ->and($media->is_shared_to_feed)->toBeTrue()
        ->and($media->media_product_type)->toBe('feed')
        ->and($media->media_type)->toBe('carousel_album')
        ->and($media->timestamp)->toBeInstanceOf(Carbon::class)
        ->and($media->children)->not->toBeNull()->toHaveCount(1)
        ->and($media->children?->firstOrFail())->toBeInstanceOf(Media::class)
        ->and($media->children?->firstOrFail()->media_type)->toBe('image');
});

it('keeps zero and false values', function (): void {
    $media = Media::fromApiData(['id' => 1, 'comments_count' => 0, 'like_count' => 0, 'is_shared_to_feed' => false]);

    expect($media->values())->toMatchArray(['comments_count' => 0, 'like_count' => 0, 'is_shared_to_feed' => false]);
});

it('omits null values and sorts keys', function (): void {
    $values = Media::fromApiData(['id' => 1, 'permalink' => 'p'])->values();

    expect($values)->toBe(['id' => 1, 'permalink' => 'p']);
});

it('caches itself by id', function (): void {
    $media = Media::fromApiData(['id' => 99]);

    expect(Cache::get('instagram_media_99'))->toEqual($media);
});
