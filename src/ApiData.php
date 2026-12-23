<?php

declare(strict_types=1);

namespace MarcoRieser\StatamicInstagram;

use Illuminate\Support\Arr;
use UnexpectedValueException;

/**
 * Reads typed values out of decoded Meta API payloads and the addon config, which are untyped.
 */
final class ApiData
{
    /**
     * @param  array<array-key, mixed>  $data
     */
    public static function string(array $data, string $key): ?string
    {
        $value = Arr::get($data, $key);

        return is_string($value) || is_int($value) ? (string) $value : null;
    }

    /**
     * @param  array<array-key, mixed>  $data
     */
    public static function int(array $data, string $key): ?int
    {
        $value = Arr::get($data, $key);

        return is_numeric($value) ? (int) $value : null;
    }

    /**
     * @param  array<array-key, mixed>  $data
     */
    public static function bool(array $data, string $key): ?bool
    {
        $value = Arr::get($data, $key);

        return $value === null ? null : filter_var($value, FILTER_VALIDATE_BOOL, FILTER_NULL_ON_FAILURE);
    }

    /**
     * A number from the addon config, which may be a string when it comes from env().
     */
    public static function configInt(string $key): int
    {
        return self::int(config()->array('statamic-instagram'), $key)
            ?? throw new UnexpectedValueException("The config value \"statamic-instagram.$key\" must be a number.");
    }

    public static function configString(string $key): string
    {
        return self::string(config()->array('statamic-instagram'), $key)
            ?: throw new UnexpectedValueException("The config value \"statamic-instagram.$key\" is missing.");
    }

    /**
     * @return list<array<array-key, mixed>>
     */
    public static function records(mixed $value): array
    {
        if ($value === null) {
            return [];
        }

        if (! is_array($value)) {
            throw new UnexpectedValueException('Expected a list of records.');
        }

        $records = [];

        foreach ($value as $record) {
            if (! is_array($record)) {
                throw new UnexpectedValueException('Expected a list of records.');
            }

            $records[] = $record;
        }

        return $records;
    }
}
