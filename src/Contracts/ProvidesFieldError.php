<?php

declare(strict_types=1);

namespace Labrodev\Team\Contracts;

/**
 * A domain exception that maps to a single form-field error at the HTTP boundary.
 * Register a render mapping in the consuming application (redirect back with
 * withErrors(), or a 422 JSON body) — never construct a ValidationException.
 */
interface ProvidesFieldError
{
    public function field(): string;

    public function userMessage(): string;
}
