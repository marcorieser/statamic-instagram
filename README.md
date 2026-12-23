# Statamic Instagram Business API

> Statamic Instagram Business API lets you fetch data via the Instagram Business API into your Statamic site.

## Features

- Fetch Instagram posts via Meta's [Instagram Business API](https://developers.facebook.com/docs/instagram-platform)
- Fetch Instagram profile data via Meta's [Instagram Business API](https://developers.facebook.com/docs/instagram-platform)
- Supports Unified login (default) and Instagram login
- Auto refreshing of Instagram login Access Tokens

## Requirements

- PHP 8.5+
- Laravel 13+
- Statamic 6.11+

## How to Install

You can install this addon via Composer:

``` bash
composer require marcorieser/statamic-instagram
```

## How to Use

### Installation

- Install the addon
- Create an Access Token and add it to your `.env` file, see [Creating a Meta App / an Access Token](#creating-a-meta-app--an-access-token). If you already have one, add it as `INSTAGRAM_ACCESS_TOKEN`.
- (Optionally) Publish the addon config by running `php artisan vendor:publish --tag=statamic-instagram-config`

### Creating a Meta App / an Access Token

Meta recommends [Unified login](https://developers.facebook.com/documentation/instagram-platform/overview) for new integrations, and it is the default of this addon. Use the Instagram login steps only if you already have an Instagram login token or your app offers `API setup with Instagram login`. In that case set `INSTAGRAM_LOGIN_METHOD=instagram`.

#### Unified login

You need an Instagram Business or Creator account and a Meta business portfolio (free).

1. Create an app at https://developers.facebook.com with the use case `Manage messaging & content on Instagram` and connect it to your business portfolio.
2. Open `Use cases` > `Customize` and select `API setup with Unified login`.
3. Create a configuration with the access token type `System user access token`, expiration `Never`, your Instagram account as asset and the permission `instagram_basic`.
4. Generate the token and add it to your `.env` file:
    ```
    INSTAGRAM_ACCESS_TOKEN=your-token
    ```
5. Only if the token has more than one Instagram account assigned: set `INSTAGRAM_USER_ID`. You find the IDs at `https://graph.facebook.com/v26.0/me/assigned_instagram_accounts?access_token=your-token`.

If the API answers with a permission error, add `pages_show_list`, `pages_read_engagement` and `business_management` to the configuration.
With the expiration `Never`, the token does not expire and the addon does not refresh it. A token with a fixed expiration is not refreshed by the addon either, so you have to replace it yourself.
Meta changes its setup screens regularly. If a label differs, follow Meta's [documentation](https://developers.facebook.com/documentation/instagram-platform).

#### Instagram login

You need an Instagram Business or Creator account. Meant for existing Instagram login integrations and for apps that offer `API setup with Instagram login`.

1. Create an app at https://developers.facebook.com (use case `Other`, app type `Business`) and add `Instagram` as a product.
2. Open `API setup with Instagram login`. If your Instagram account is not selectable, add it as an `Instagram Tester` under `App roles` > `Roles` and accept the invitation in the Instagram app.
3. At `1. Generate access tokens`, add your Instagram account and generate a token with the permission `instagram_business_basic`.
4. Add the token to your `.env` file:
    ```
    INSTAGRAM_LOGIN_METHOD=instagram
    INSTAGRAM_ACCESS_TOKEN=your-token
    ```

The token is valid for 60 days. The addon refreshes it automatically, see [Refreshing Tokens](#refreshing-tokens).
For more details see Meta's [documentation](https://developers.facebook.com/docs/instagram-platform/instagram-api-with-instagram-login/create-a-meta-app-with-instagram).

### Configuration

Publish the config with `php artisan vendor:publish --tag=statamic-instagram-config` to change a value. Values read from `.env` are strings, which is fine.

| Key | Default | Description |
|---|---|---|
| `limit` | `12` | Default number of posts for `{{ instagram:feed }}`. |
| `max_items` | `50` | Number of posts fetched and cached per account. The `limit` of a tag can not exceed it. |
| `cache.prefix` | `instagram` | Prefix of every cache key. |
| `cache.ttl` | `86400` | Seconds until the data is fetched again. |
| `cache.stale_ttl` | `604800` | If fetching fails, the last good copy is served for up to this many seconds. The exception is reported and a `MarcoRieser\StatamicInstagram\Events\FetchFailed` event is dispatched. |

`accounts` is keyed by handle, and the first account is the default. Each account has these keys:

| Key | Description |
|---|---|
| `login` | `unified` (default, `INSTAGRAM_LOGIN_METHOD`) or `instagram`. |
| `access_token` | The token (`INSTAGRAM_ACCESS_TOKEN`). |
| `user_id` | Optional (`INSTAGRAM_USER_ID`). Skips the user id lookup and picks one account if a Unified token has several. |

### Display the feed

There is a `{{ instagram:feed }}` tag, that fetches the media from the API and returns them as an array.

- The `limit` parameter defaults to `12`.
- The `handle` parameter defaults to the first account in the config.

```antlers
{{ instagram:feed limit="12" handle="rickastley" }}
    {{ id }}
    {{ caption }}
    {{ comments_count }}
    {{ is_shared_to_feed }}
    {{ like_count }}
    {{ media_product_type }}
    {{ media_type }}
    {{ media_url }}
    {{ permalink }}
    {{ thumbnail_url }}
    {{ timestamp }}
    {{ username }}
    
    {{ children }}
        {{ id }}
        {{ comments_count }}
        {{ like_count }}
        {{ media_product_type }}
        {{ media_type }}
        {{ media_url }}
        {{ permalink }}
        {{ thumbnail_url }}
        {{ timestamp }}
        {{ username }}
    {{ /children }}
{{ /instagram:feed }}
```

### Display a specific media

There is a `{{ instagram:media }}` tag, that fetches just one specific media.

- The `id` parameter is required.
- The `handle` parameter defaults to the first account in the config.

```antlers
{{ instagram:media id="18051623968824939" handle="rickastley" }}
    {{ id }}
    {{ caption }}
    {{ comments_count }}
    {{ is_shared_to_feed }}
    {{ like_count }}
    {{ media_product_type }}
    {{ media_type }}
    {{ media_url }}
    {{ permalink }}
    {{ thumbnail_url }}
    {{ timestamp }}
    {{ username }}

    {{ children }}
        {{ id }}
        {{ comments_count }}
        {{ like_count }}
        {{ media_product_type }}
        {{ media_type }}
        {{ media_url }}
        {{ permalink }}
        {{ thumbnail_url }}
        {{ timestamp }}
        {{ username }}
    {{ /children }}
{{ /instagram:media }}
```

### Display profile data

There is a `{{ instagram:profile }}` tag, that fetches the profile information from the API and returns them as an array.

- The `handle` parameter defaults to the first account in the config.

```antlers
{{ instagram:profile handle="rickastley" }}
    {{ id }}
    {{ followers_count }}
    {{ follows_count }}
    {{ media_count }}
    {{ biography }}
    {{ name }}
    {{ profile_picture_url }}
    {{ username }}
    {{ website }}
{{ /instagram:profile }}
```

### Manipulate an image

You can manipulate external Instagram image URLs with Glide as usual:

```antlers
{{ instagram:feed }}
    {{ glide src="{thumbnail_url ?? media_url}" format="webp" width="500" }}
        <img src="{{ url }}" width="{{ width }}" height="{{ height }}" alt="...">
    {{ /glide }}
{{ /instagram:feed }}
```

### Refreshing Tokens

This only applies to Instagram login. The addon never refreshes Unified login tokens, see [Unified login](#unified-login).

A long-lived access token is valid for two months.
This would mean that it has to be refreshed manually before it expires. 
When using the `{{ instagram:feed }}`, `{{ instagram:media }}` and `{{ instagram:profile }}` tags,
this is handled automatically for you. 

If you use the API exclusively in PHP, please make sure that you update the token yourself via the scheduler:
```php
Schedule::call(fn () => app(\MarcoRieser\StatamicInstagram\Instagram::class)->refreshToken())->weekly();
```

Please note that the frequency has to be between one day and the mentioned two months until the token expires.


### Child Media (Album)

The children of an album (`children`) are fetched together with the feed and the media, without extra requests. `children` is `null` for a post without children.

### Using the API in PHP

The `Instagram` class is stateless. Every method takes the handle of the account it is for, and the default account is the first one in the config:

- `profile(?string $handle = null): Profile`
- `feed(string ...$handles): Collection`
- `media(int $id, ?string $handle = null): Media`
- `refreshToken(?string $handle = null): bool`

`feed()` returns the latest `max_items` posts as a Collection of `Media` objects, newest first. With several handles it merges their feeds. Limit, offset and filters are up to you:

```php
return app(\MarcoRieser\StatamicInstagram\Instagram::class)
    ->feed('rickastley')
    ->take(12);
```

## License

Statamic Instagram Business API is paid software with an open-source codebase. 
If you want to use it, you’ll need to buy a license from the Statamic Marketplace. 
The license is valid for only one project. Statamic itself is commercial software and has its own license.
