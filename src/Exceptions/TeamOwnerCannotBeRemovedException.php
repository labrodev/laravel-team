<?php

declare(strict_types=1);

namespace Labrodev\Team\Exceptions;

use Illuminate\Database\Eloquent\Model;
use Labrodev\Team\Contracts\ProvidesFlashError;
use Labrodev\Team\Contracts\TeamMember;
use RuntimeException;

final class TeamOwnerCannotBeRemovedException extends RuntimeException implements ProvidesFlashError
{
    private function __construct(string $message)
    {
        parent::__construct($message);
    }

    public static function make(Model&TeamMember $user): self
    {
        return new self(sprintf('User %s is the team owner and cannot be removed.', (string) $user->getKey()));
    }

    public function userMessage(): string
    {
        return trans('The team owner cannot be removed.');
    }
}
