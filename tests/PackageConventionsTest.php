<?php

declare(strict_types=1);

use Illuminate\Support\Arr;
use Illuminate\Support\Collection;
use MarcoRieser\StatamicInstagram\Tags\Instagram;
use Symfony\Component\Finder\Finder;

/**
 * @return Collection<int, string>
 */
function phpFiles(string ...$directories): Collection
{
    $paths = [];

    foreach (Finder::create()->files()->in(array_map(fn (string $directory): string => __DIR__.'/../'.$directory, $directories))->name('*.php') as $file) {
        $paths[] = $file->getRealPath();
    }

    return collect($paths)
        ->reject(fn (string|false $path): bool => $path === false || $path === __FILE__)
        ->values();
}

it('documents every tag in the README', function (): void {
    $readme = (string) file_get_contents(__DIR__.'/../README.md');

    $tags = collect((new ReflectionClass(Instagram::class))->getMethods(ReflectionMethod::IS_PUBLIC))
        ->filter(fn (ReflectionMethod $method): bool => $method->class === Instagram::class)
        ->map(fn (ReflectionMethod $method): string => 'instagram:'.$method->getName());

    expect($tags)->not->toBeEmpty();

    foreach ($tags as $tag) {
        expect($readme)->toContain('{{ '.$tag);
    }
});

it('documents every config key in the README', function (): void {
    $readme = (string) file_get_contents(__DIR__.'/../README.md');
    $keys = collect(Arr::dot(Arr::except(config()->array('statamic-instagram'), 'accounts')))
        ->keys()
        ->merge(array_keys(config()->array('statamic-instagram.accounts.default')));

    expect($keys)->toContain('limit', 'max_items', 'cache.ttl', 'access_token');

    foreach ($keys as $key) {
        expect($readme)->toContain('`'.$key.'`');
    }
});

it('only suppresses PHPStan with an identifier and a reason', function (): void {
    $suppressions = phpFiles('src', 'tests')
        ->flatMap(fn (string $file): array => preg_grep('/@phpstan-ignore/', file($file, FILE_IGNORE_NEW_LINES) ?: []) ?: [])
        ->reject(fn (string $line): bool => preg_match('/@phpstan-ignore\s+[\w.]+\s+--\s+\S/', $line) === 1);

    expect($suppressions)->toBeEmpty()
        ->and(file_exists(__DIR__.'/../phpstan-baseline.neon'))->toBeFalse()
        ->and(file_get_contents(__DIR__.'/../phpstan.neon.dist'))->not->toContain('ignoreErrors');
});

it('declares what every test covers', function (): void {
    $files = phpFiles('tests/Unit', 'tests/Feature');

    expect($files)->not->toBeEmpty();

    $files->each(function (string $file): void {
        $source = (string) file_get_contents($file);

        expect($source)->toMatch('/^covers\(|coversNothing\(\)/m')
            ->and($source)->not->toContain('mutates(');
    });
});
