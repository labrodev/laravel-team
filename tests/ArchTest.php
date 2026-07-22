<?php

declare(strict_types=1);

use Illuminate\Support\Facades\File;
use Illuminate\Validation\ValidationException;

arch('all package code declares strict types')
    ->expect('Labrodev\Team')
    ->toUseStrictTypes();

arch('actions are final')
    ->expect('Labrodev\Team\Actions')
    ->toBeFinal();

arch('queries are final')
    ->expect('Labrodev\Team\Queries')
    ->toBeFinal();

arch('rules are final')
    ->expect('Labrodev\Team\Rules')
    ->toBeFinal();

arch('exceptions are final')
    ->expect('Labrodev\Team\Exceptions')
    ->toBeFinal();

arch('ValidationException is never used by the package')
    ->expect('Labrodev\Team')
    ->not->toUse(ValidationException::class)
    ->ignoring('Labrodev\Team\Tests');

test('no bare RuntimeException is thrown in src', function () {
    $files = File::allFiles(dirname(__DIR__).'/src');

    foreach ($files as $file) {
        expect($file->getContents())
            ->not->toContain('throw new RuntimeException(')
            ->not->toContain('throw new \RuntimeException(');
    }
});
