<?php

declare(strict_types=1);

namespace Labrodev\Team\Exceptions;

use Illuminate\Database\Eloquent\Model;
use Labrodev\Team\Contracts\ProvidesFlashError;
use Labrodev\Team\Contracts\TeamMember;
use RuntimeException;

final class UserAlreadyInTeamException extends RuntimeException implements ProvidesFlashError
{
    private function __construct(string $message)
    {
        parent::__construct($message);
    }

    public static function make(Model&TeamMember $user): self
    {
        return new self(sprintf('User %s already belongs to a team.', (string) $user->getKey()));
    }

    public function userMessage(): string
    {
        return trans('You already belong to a team and cannot join another.');
    }
}
