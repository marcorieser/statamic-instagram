<?php

declare(strict_types=1);

namespace MarcoRieser\StatamicInstagram\Tags;

use Closure;
use Exception;
use Illuminate\Support\Collection;
use InvalidArgumentException;
use MarcoRieser\StatamicInstagram\ApiData;
use MarcoRieser\StatamicInstagram\Instagram as Api;
use MarcoRieser\StatamicInstagram\Models\Media;
use MarcoRieser\StatamicInstagram\Models\Profile;
use Statamic\Tags\Tags;

class Instagram extends Tags
{
    /**
     * The {{ instagram:profile handle="rickastley" }} tag.
     */
    public function profile(): ?Profile
    {
        $handle = $this->account();
        $this->refreshToken($handle);

        return $this->guard(fn (Api $api): Profile => $api->profile($handle));
    }

    /**
     * The {{ instagram:feed limit="12" handle="rickastley" }} tag.
     *
     * @return Collection<int, Media>
     */
    public function feed(): Collection
    {
        $handle = $this->account();
        $this->refreshToken($handle);

        return $this->guard(fn (Api $api): Collection => $api
            ->feed(...array_filter([$handle]))
            ->take($this->limit())) ?? new Collection;
    }

    /**
     * The {{ instagram:media id="17916135464919603" handle="rickastley" }} tag.
     */
    public function media(): ?Media
    {
        $handle = $this->account();
        $this->refreshToken($handle);

        return $this->guard(fn (Api $api): Media => $api->media(
            $this->params->int('id') ?: throw new InvalidArgumentException('The "id" parameter is required.'),
            $handle,
        ));
    }

    /**
     * A failing refresh must not stop the tag from rendering the cached data.
     */
    protected function refreshToken(?string $handle): void
    {
        $this->guard(fn (Api $api): bool => $api->refreshToken($handle));
    }

    /**
     * Rethrows in debug mode. Otherwise it reports the exception and returns null, so a failing
     * API does not break the page.
     *
     * @template T
     *
     * @param  Closure(Api): T  $callback
     * @return T|null
     */
    protected function guard(Closure $callback): mixed
    {
        try {
            return $callback(resolve(Api::class));
        } catch (Exception $e) {
            if (app()->hasDebugModeEnabled() && ! app()->isProduction()) {
                throw $e;
            }

            report($e);

            return null;
        }
    }

    protected function account(): ?string
    {
        $handle = $this->params->get('handle');

        return is_string($handle) && $handle !== '' ? $handle : null;
    }

    protected function limit(): int
    {
        return $this->params->int('limit') ?: ApiData::configInt('limit');
    }
}
