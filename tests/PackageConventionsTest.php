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
    $config = config()->array('statamic-instagram');
    $keys = collect(Arr::dot(Arr::except($config, 'accounts')))
        ->keys()
        ->merge(array_keys(config()->array('statamic-instagram.accounts.0')));

    expect($keys)->toContain('limit', 'cache.duration', 'handle');

    foreach ($keys as $key) {
        expect($readme)->toContain('`'.$key.'`');
    }
});

it('keeps an unreleased section in the changelog', function (): void {
    expect(file_get_contents(__DIR__.'/../CHANGELOG.md'))->toContain('## [Unreleased]');
});

it('does not suppress PHPStan', function (): void {
    $suppressions = phpFiles('src', 'tests')
        ->filter(fn (string $file): bool => str_contains((string) file_get_contents($file), '@phpstan-ignore'));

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
