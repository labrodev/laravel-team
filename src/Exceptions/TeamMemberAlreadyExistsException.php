<?php

declare(strict_types=1);

namespace Labrodev\Team\Exceptions;

use Labrodev\Team\Contracts\ProvidesFieldError;
use RuntimeException;

final class TeamMemberAlreadyExistsException extends RuntimeException implements ProvidesFieldError
{
    private function __construct(string $message)
    {
        parent::__construct($message);
    }

    public static function make(string $email): self
    {
        return new self(sprintf('The email %s already belongs to a team member.', $email));
    }

    public function field(): string
    {
        return 'email';
    }

    public function userMessage(): string
    {
        return trans('This user is already a member of the team.');
    }
}
