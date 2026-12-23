<?php

declare(strict_types=1);

namespace MarcoRieser\StatamicInstagram;

use Carbon\CarbonInterface;
use Closure;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Arr;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\ItemNotFoundException;
use MarcoRieser\StatamicInstagram\Models\Account;
use MarcoRieser\StatamicInstagram\Models\Media;
use MarcoRieser\StatamicInstagram\Models\Profile;
use RuntimeException;

class InstagramAPI
{
    protected string $apiBaseUrl = 'https://graph.instagram.com';

    protected ?string $handle = null;

    protected ?int $limit = null;

    protected ?Account $account = null;

    public static function cacheKey(int|string ...$parts): string
    {
        return implode('_', [ApiData::string(static::settings(), 'cache.key_prefix'), ...$parts]);
    }

    public static function cacheExpiry(): CarbonInterface
    {
        return now()->addSeconds(ApiData::int(static::settings(), 'cache.duration') ?? 0);
    }

    public function profile(): Profile
    {
        return Cache::remember(
            static::cacheKey($this->getAccount()->handle, 'profile'),
            static::cacheExpiry(),
            function (): Profile {
                $response = Http::get("{$this->businessApiBaseUrl()}/{$this->getUserId()}", [
                    'fields' => collect([
                        'biography',
                        'followers_count',
                        'follows_count',
                        'id',
                        'media_count',
                        'name',
                        'profile_picture_url',
                        'username',
                        'website',
                    ])->join(','),
                    'access_token' => $this->getAccount()->accessToken,
                ]);

                if (! $response->successful()) {
                    throw new RuntimeException($this->formatException('Could not fetch profile from API.', $response));
                }

                return Profile::fromApiData($response->collect()->all());
            },
        );
    }

    /**
     * @return Collection<int, Media>
     */
    public function feed(): Collection
    {
        return Cache::remember(
            static::cacheKey($this->getAccount()->handle, 'feed', $this->getLimit(), (int) static::includesChildPosts()),
            static::cacheExpiry(),
            function (): Collection {
                $response = Http::get("{$this->businessApiBaseUrl()}/{$this->getUserId()}/media", [
                    'limit' => $this->getLimit(),
                    'fields' => collect([
                        'id',
                        'caption',
                        'comments_count',
                        'is_shared_to_feed',
                        'like_count',
                        'media_product_type',
                        'media_type',
                        'media_url',
                        'permalink',
                        'thumbnail_url',
                        'timestamp',
                        'username',
                        'children',
                    ])->join(','),
                    'access_token' => $this->getAccount()->accessToken,
                ]);

                if (! $response->successful()) {
                    throw new RuntimeException($this->formatException('Could not fetch media list from API.', $response));
                }

                return collect(ApiData::records($response->json('data')))
                    ->map($this->completeChildMedia())
                    ->map(Media::fromApiData(...));
            },
        );
    }

    public function getAccount(): Account
    {
        if (! $this->account instanceof Account) {
            $handle = $this->getHandle();

            $account = Arr::first($this->accounts(), fn (array $account): bool => ApiData::string($account, 'handle') === $handle);

            if ($account === null) {
                throw new ItemNotFoundException("No Instagram account with the handle \"$handle\" specified in config.");
            }

            $this->account = Account::fromConfig($account);
        }

        return $this->account;
    }

    public function getLimit(): int
    {
        if ($this->limit === null) {
            $limit = ApiData::int(static::settings(), 'limit') ?? 0;

            if ($limit === 0) {
                throw new ItemNotFoundException('Default Instagram limit not specified in config.');
            }

            $this->limit = $limit;
        }

        return $this->limit;
    }

    public function setLimit(int $limit): static
    {
        $this->limit = $limit;

        return $this;
    }

    public function getUserId(): string
    {
        if ($userId = $this->getAccount()->userId) {
            return $userId;
        }

        return Cache::remember(
            static::cacheKey($this->getAccount()->handle, 'user_id'),
            static::cacheExpiry(),
            fn (): string => $this->getAccount()->usesUnifiedLogin()
                ? $this->fetchUnifiedUserId()
                : $this->fetchInstagramUserId(),
        );
    }

    public function getHandle(): string
    {
        $this->handle ??= ApiData::string($this->accounts()[0], 'handle')
            ?? throw new ItemNotFoundException('The first Instagram account in config has no handle.');

        return $this->handle;
    }

    public function setHandle(string $handle): static
    {
        $this->handle = $handle;

        return $this;
    }

    public function media(int $id): ?Media
    {
        $cached = Cache::get(static::cacheKey('media', $id));

        if ($cached instanceof Media) {
            return $cached;
        }

        return collect([$this->fetchMedia($id)])
            ->map($this->completeChildMedia())
            ->map(Media::fromApiData(...))
            ->first();
    }

    public function refreshAccessToken(): bool
    {
        // Unified login uses system-user tokens, which are not refreshed here. They do not expire when created with the expiration "Never".
        if ($this->getAccount()->usesUnifiedLogin()) {
            return true;
        }

        $failedKey = static::cacheKey($this->getAccount()->handle, 'token_refresh_failed');

        if (Cache::has($failedKey)) {
            return false;
        }

        $durationMinOneDayMaxTwoMonths = min(
            now()->addMonths(2)->subDay(),
            max(
                static::cacheExpiry(),
                now()->addDay(),
            ),
        );

        try {
            return Cache::remember(
                static::cacheKey($this->getAccount()->handle, 'token_refreshed'),
                $durationMinOneDayMaxTwoMonths,
                function (): true {
                    $response = Http::get("$this->apiBaseUrl/refresh_access_token", [
                        'grant_type' => 'ig_refresh_token',
                        'access_token' => $this->getAccount()->accessToken,
                    ]);

                    if (! $response->successful()) {
                        throw new RuntimeException($this->formatException("Could not refresh access token for {$this->getAccount()->handle} account.", $response));
                    }

                    return true;
                },
            );
        } catch (RuntimeException $e) {
            Cache::put($failedKey, true, now()->addMinutes(15));

            throw $e;
        }
    }

    /**
     * The addon config. Read loosely, as values coming from env() are strings.
     *
     * @return array<array-key, mixed>
     */
    protected static function settings(): array
    {
        return config()->array('statamic-instagram');
    }

    protected static function includesChildPosts(): bool
    {
        return ApiData::bool(static::settings(), 'include_child_posts') ?? false;
    }

    /**
     * @return non-empty-list<array<array-key, mixed>>
     */
    protected function accounts(): array
    {
        $accounts = ApiData::records(static::settings()['accounts'] ?? null);

        if ($accounts === []) {
            throw new ItemNotFoundException('No instagram accounts specified in config.');
        }

        return $accounts;
    }

    protected function businessApiBaseUrl(): string
    {
        return $this->getAccount()->usesUnifiedLogin()
            ? 'https://graph.facebook.com/v26.0'
            : 'https://graph.instagram.com/v22.0';
    }

    protected function fetchInstagramUserId(): string
    {
        $response = Http::get("{$this->businessApiBaseUrl()}/me", [
            'fields' => 'user_id',
            'access_token' => $this->getAccount()->accessToken,
        ]);

        $userId = $response->successful() ? ApiData::string($response->collect()->all(), 'user_id') : null;

        if ($userId === null || $userId === '') {
            throw new RuntimeException($this->formatException('Could not fetch user_id from API.', $response));
        }

        return $userId;
    }

    protected function fetchUnifiedUserId(): string
    {
        $response = Http::get("{$this->businessApiBaseUrl()}/me/assigned_instagram_accounts", [
            'access_token' => $this->getAccount()->accessToken,
        ]);

        if (! $response->successful()) {
            throw new RuntimeException($this->formatException('Could not fetch assigned Instagram accounts from API.', $response));
        }

        $ids = collect(ApiData::records($response->json('data')))
            ->map(fn (array $account): ?string => ApiData::string($account, 'id'));

        if ($ids->count() !== 1) {
            throw new RuntimeException("Expected one Instagram account for this token, found {$ids->count()}. Set \"user_id\" in the account config to choose one.");
        }

        return $ids->first() ?? throw new RuntimeException('The assigned Instagram account has no id.');
    }

    /**
     * @return Closure(array<array-key, mixed>): array<array-key, mixed>
     */
    protected function completeChildMedia(): Closure
    {
        return function (array $media): array {
            if (! static::includesChildPosts()) {
                $media['children'] = null;

                return $media;
            }

            if (Arr::has($media, 'children')) {
                $media['children'] = collect(ApiData::records(Arr::get($media, 'children.data')))
                    ->map(fn (array $child): ?array => ($id = ApiData::int($child, 'id')) === null ? null : $this->fetchChildMedia($id))
                    ->filter()
                    ->map($this->completeChildMedia())
                    ->all();
            }

            return $media;
        };
    }

    /**
     * @return array<array-key, mixed>
     */
    protected function fetchChildMedia(int $id): array
    {
        $response = Http::get("{$this->businessApiBaseUrl()}/$id", [
            'fields' => collect([
                'id',
                'comments_count',
                'like_count',
                'media_product_type',
                'media_type',
                'media_url',
                'permalink',
                'thumbnail_url',
                'timestamp',
                'username',
            ])->join(','),
            'access_token' => $this->getAccount()->accessToken,
        ]);

        if (! $response->successful()) {
            throw new RuntimeException($this->formatException("Could not retrieve media with id $id.", $response));
        }

        return $response->collect()->all();
    }

    /**
     * @return array<array-key, mixed>
     */
    protected function fetchMedia(int $id): array
    {
        $response = Http::get("{$this->businessApiBaseUrl()}/$id", [
            'fields' => collect([
                'id',
                'caption',
                'comments_count',
                'is_shared_to_feed',
                'like_count',
                'media_product_type',
                'media_type',
                'media_url',
                'permalink',
                'thumbnail_url',
                'timestamp',
                'username',
                'children',
            ])->join(','),
            'access_token' => $this->getAccount()->accessToken,
        ]);

        if (! $response->successful()) {
            throw new RuntimeException($this->formatException("Could not retrieve media with id $id.", $response));
        }

        return $response->collect()->all();
    }

    protected function formatException(string $message, Response $response): string
    {
        $error = $response->json('error');

        if (! $error) {
            return $message;
        }

        return $message.' '.json_encode($error);
    }
}
