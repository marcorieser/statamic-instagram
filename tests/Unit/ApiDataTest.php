<?php

declare(strict_types=1);

use MarcoRieser\StatamicInstagram\ApiData;

covers(ApiData::class);

it('reads strings and ints as strings but nothing else', function (): void {
    $data = ['a' => 'x', 'b' => 7, 'c' => true, 'd' => 1.5, 'e' => ['x']];

    expect(ApiData::string($data, 'a'))->toBe('x')
        ->and(ApiData::string($data, 'b'))->toBe('7')
        ->and(ApiData::string($data, 'c'))->toBeNull()
        ->and(ApiData::string($data, 'd'))->toBeNull()
        ->and(ApiData::string($data, 'e'))->toBeNull()
        ->and(ApiData::string($data, 'missing'))->toBeNull();
});

it('reads numeric values as ints', function (): void {
    expect(ApiData::int(['a' => '12', 'b' => 3], 'a'))->toBe(12)
        ->and(ApiData::int(['a' => '12', 'b' => 3], 'b'))->toBe(3)
        ->and(ApiData::int(['a' => 'x'], 'a'))->toBeNull();
});

it('reads booleans without treating the string "false" as true', function (): void {
    $data = ['a' => true, 'b' => 'false', 'c' => '1', 'd' => 0, 'e' => 'maybe'];

    expect(ApiData::bool($data, 'a'))->toBeTrue()
        ->and(ApiData::bool($data, 'b'))->toBeFalse()
        ->and(ApiData::bool($data, 'c'))->toBeTrue()
        ->and(ApiData::bool($data, 'd'))->toBeFalse()
        ->and(ApiData::bool($data, 'e'))->toBeNull()
        ->and(ApiData::bool($data, 'missing'))->toBeNull();
});

it('returns records, treats null as empty and rejects malformed lists', function (): void {
    expect(ApiData::records([['id' => 1], ['id' => 2]]))->toBe([['id' => 1], ['id' => 2]])
        ->and(ApiData::records(null))->toBeEmpty()
        ->and(fn (): array => ApiData::records([['id' => 1], 'oops']))->toThrow(UnexpectedValueException::class)
        ->and(fn (): array => ApiData::records('oops'))->toThrow(UnexpectedValueException::class);
});
