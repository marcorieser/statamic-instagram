<?php

declare(strict_types=1);

namespace MarcoRieser\StatamicInstagram\Tags;

use Exception;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Log;
use InvalidArgumentException;
use MarcoRieser\StatamicInstagram\InstagramAPI;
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
        try {
            $api = $this->api();

            $this->refreshAccessToken($api);

            return $api->profile();
        } catch (Exception $e) {
            if ($this->shouldLog()) {
                Log::error($e->getMessage(), ['exception' => $e]);

                return null;
            }

            throw $e;
        }
    }

    /**
     * The {{ instagram:feed limit="12" handle="rickastley" }} tag.
     *
     * @return Collection<int, Media>
     */
    public function feed(): Collection
    {
        try {
            $api = $this->api();

            if ($limit = $this->params->int('limit')) {
                $api->setLimit($limit);
            }

            $this->refreshAccessToken($api);

            return $api->feed();
        } catch (Exception $e) {
            if ($this->shouldLog()) {
                Log::error($e->getMessage(), ['exception' => $e]);

                return new Collection;
            }

            throw $e;
        }
    }

    /**
     * The {{ instagram:media id="17916135464919603" handle="rickastley" }} tag.
     */
    public function media(): ?Media
    {
        try {
            $api = $this->api();

            if (! ($id = $this->params->int('id'))) {
                throw new InvalidArgumentException('The "id" parameter is required.');
            }

            $this->refreshAccessToken($api);

            return $api->media($id);
        } catch (Exception $e) {
            if ($this->shouldLog()) {
                Log::error($e->getMessage(), ['exception' => $e]);

                return null;
            }

            throw $e;
        }
    }

    protected function api(): InstagramAPI
    {
        $api = resolve(InstagramAPI::class);
        $handle = $this->params->get('handle');

        if (is_string($handle) && $handle !== '') {
            $api->setHandle($handle);
        }

        return $api;
    }

    protected function refreshAccessToken(InstagramAPI $api): void
    {
        try {
            $api->refreshAccessToken();
        } catch (Exception $e) {
            if (! $this->shouldLog()) {
                throw $e;
            }

            Log::warning($e->getMessage());
        }
    }

    protected function shouldLog(): bool
    {
        return app()->isProduction() || ! app()->hasDebugModeEnabled();
    }
}
