<?php

declare(strict_types=1);

namespace MarcoRieser\StatamicInstagram;

use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use MarcoRieser\StatamicInstagram\Cache\Store;
use MarcoRieser\StatamicInstagram\Graph\Client;
use MarcoRieser\StatamicInstagram\Graph\RequestFailed;
use MarcoRieser\StatamicInstagram\Models\Media;
use MarcoRieser\StatamicInstagram\Models\Profile;
use UnexpectedValueException;

/**
 * The PHP API. It is stateless: every call names the account it is for.
 */
final readonly class Instagram
{
    public function __construct(
        private Accounts $accounts,
        private Store $store,
    ) {}

    public function profile(?string $handle = null): Profile
    {
        $account = $this->accounts->get($handle);
        $client = new Client($account);

        return Profile::fromArray($this->store->remember(
            fn (): array => $client->profile($this->userId($account, $client)),
            $account->handle,
            'profile',
        ));
    }

    /**
     * The latest posts of the given accounts (the default account without handles), newest first.
     * Limit, offset and filters are for the caller, as every account is cached as one list.
     *
     * @return Collection<int, Media>
     */
    public function feed(string ...$handles): Collection
    {
        return collect($handles === [] ? [null] : $handles)
            ->flatMap(fn (?string $handle): Collection => $this->accountFeed($this->accounts->get($handle)))
            ->sortByDesc(fn (Media $media): int => $media->timestamp?->getTimestamp() ?? 0)
            ->values();
    }

    public function media(int $id, ?string $handle = null): Media
    {
        $account = $this->accounts->get($handle);
        $client = new Client($account);

        return Media::fromArray($this->store->remember(
            fn (): array => $client->media($id),
            $account->handle,
            'media',
            (string) $id,
        ));
    }

    /**
     * Refreshes an Instagram login token at most once a day, and not again for 15 minutes after a failure.
     * Unified login tokens are not refreshed.
     *
     * @throws RequestFailed
     */
    public function refreshToken(?string $handle = null): bool
    {
        $account = $this->accounts->get($handle);

        if (! $account->loginMethod->refreshable()) {
            return true;
        }

        $failed = "instagram:{$account->handle}:token_refresh_failed";

        if (Cache::has($failed)) {
            return false;
        }

        return Cache::remember("instagram:{$account->handle}:token_refreshed", now()->addDay(), function () use ($account, $failed): true {
            try {
                (new Client($account))->refreshToken();
            } catch (RequestFailed $e) {
                Cache::put($failed, true, now()->addMinutes(15));

                throw $e;
            }

            return true;
        });
    }

    /**
     * @return Collection<int, Media>
     */
    private function accountFeed(Account $account): Collection
    {
        $client = new Client($account);

        $posts = $this->store->remember(
            fn (): array => $client->feed($this->userId($account, $client), $this->maxItems()),
            $account->handle,
            'media',
        );

        return collect(ApiData::records($posts))->map(Media::fromArray(...));
    }

    private function userId(Account $account, Client $client): string
    {
        if ($account->userId !== null) {
            return $account->userId;
        }

        $cached = $this->store->remember(
            fn (): array => ['user_id' => $client->userId()],
            $account->handle,
            'user_id',
        );

        return ApiData::string($cached, 'user_id') ?: throw new UnexpectedValueException('The cached user id is invalid.');
    }

    private function maxItems(): int
    {
        return ApiData::int(config()->array('statamic-instagram'), 'max_items') ?? throw new UnexpectedValueException('The config value "statamic-instagram.max_items" must be a number.');
    }
}
