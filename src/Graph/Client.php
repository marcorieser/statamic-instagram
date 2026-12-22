<?php

declare(strict_types=1);

namespace MarcoRieser\StatamicInstagram\Graph;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\RequestException;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use MarcoRieser\StatamicInstagram\Account;
use MarcoRieser\StatamicInstagram\ApiData;
use Throwable;
use UnexpectedValueException;

/**
 * The only class that talks to Meta's Graph API. It returns decoded arrays.
 */
final readonly class Client
{
    private const array PROFILE_FIELDS = [
        'biography',
        'followers_count',
        'follows_count',
        'id',
        'media_count',
        'name',
        'profile_picture_url',
        'username',
        'website',
    ];

    private const array MEDIA_FIELDS = [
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
    ];

    private const array CHILD_FIELDS = [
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
    ];

    public function __construct(private Account $account) {}

    public function userId(): string
    {
        if ($this->account->loginMethod->refreshable()) {
            $response = $this->get('me', ['fields' => 'user_id']);

            return ApiData::string($this->decode($response, 'Could not fetch user_id from API.'), 'user_id')
                ?: throw RequestFailed::fromResponse('Could not fetch user_id from API.', $response);
        }

        $accounts = ApiData::records($this->decode($this->get('me/assigned_instagram_accounts'), 'Could not fetch assigned Instagram accounts from API.')['data'] ?? null);

        if (count($accounts) !== 1) {
            throw new UnexpectedValueException('Expected one Instagram account for this token, found '.count($accounts).'. Set "user_id" in the account config to choose one.');
        }

        return ApiData::string($accounts[0], 'id') ?: throw new UnexpectedValueException('The assigned Instagram account has no id.');
    }

    /**
     * @return array<array-key, mixed>
     */
    public function profile(string $userId): array
    {
        return $this->decode($this->get($userId, ['fields' => implode(',', self::PROFILE_FIELDS)]), 'Could not fetch profile from API.');
    }

    /**
     * @return array<array-key, mixed>
     */
    public function media(int $id): array
    {
        return $this->normalize($this->decode($this->get((string) $id, ['fields' => $this->mediaFields()]), "Could not retrieve media with id $id."));
    }

    /**
     * The latest posts including their children, following Meta's paging until there are $max.
     *
     * @return list<array<array-key, mixed>>
     */
    public function feed(string $userId, int $max): array
    {
        $posts = [];
        $response = $this->get("$userId/media", ['fields' => $this->mediaFields(), 'limit' => $max]);

        while (true) {
            $page = $this->decode($response, 'Could not fetch media list from API.');
            $posts = [...$posts, ...array_map($this->normalize(...), ApiData::records($page['data'] ?? null))];
            $next = ApiData::string($page, 'paging.next');

            if (count($posts) >= $max || $next === null) {
                return array_slice($posts, 0, $max);
            }

            $response = $this->request()->get($next);
        }
    }

    /**
     * @return int Seconds until the refreshed token expires.
     */
    public function refreshToken(): int
    {
        $response = $this->request()->get('https://graph.instagram.com/refresh_access_token', [
            'grant_type' => 'ig_refresh_token',
            'access_token' => $this->account->accessToken,
        ]);

        return ApiData::int($this->decode($response, "Could not refresh access token for {$this->account->handle} account."), 'expires_in')
            ?? throw RequestFailed::fromResponse('The token refresh response has no expires_in.', $response);
    }

    private function mediaFields(): string
    {
        return implode(',', self::MEDIA_FIELDS).',children{'.implode(',', self::CHILD_FIELDS).'}';
    }

    /**
     * @param  array<string, int|string>  $query
     */
    private function get(string $path, array $query = []): Response
    {
        return $this->request()->get("{$this->account->loginMethod->baseUrl()}/$path", $query + ['access_token' => $this->account->accessToken]);
    }

    private function request(): PendingRequest
    {
        return Http::timeout(10)->retry(
            2,
            200,
            fn (Throwable $e): bool => $e instanceof ConnectionException || ($e instanceof RequestException && $e->response->serverError()),
            throw: false,
        );
    }

    /**
     * @return array<array-key, mixed>
     */
    private function decode(Response $response, string $message): array
    {
        if (! $response->successful()) {
            throw RequestFailed::fromResponse($message, $response);
        }

        $data = $response->json();

        return is_array($data) ? $data : throw RequestFailed::fromResponse($message, $response);
    }

    /**
     * Flattens Meta's `children: {data: [...]}` into a plain list.
     *
     * @param  array<array-key, mixed>  $media
     * @return array<array-key, mixed>
     */
    private function normalize(array $media): array
    {
        $children = is_array($media['children'] ?? null) ? ($media['children']['data'] ?? null) : null;

        return ['children' => ApiData::records($children)] + $media;
    }
}
