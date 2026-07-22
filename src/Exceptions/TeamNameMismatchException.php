<?php

declare(strict_types=1);

namespace Labrodev\Team\Exceptions;

use Labrodev\Team\Contracts\ProvidesFieldError;
use Labrodev\Team\Models\Team;
use RuntimeException;

final class TeamNameMismatchException extends RuntimeException implements ProvidesFieldError
{
    private function __construct(string $message)
    {
        parent::__construct($message);
    }

    public static function make(Team $team): self
    {
        return new self(sprintf('The confirmation name did not match team %s.', $team->name));
    }

    public function field(): string
    {
        return 'name';
    }

    public function userMessage(): string
    {
        return trans('The team name does not match.');
    }
}
