<?php

declare(strict_types=1);

namespace Labrodev\Team\Exceptions;

use Labrodev\Team\Contracts\ProvidesFieldError;
use RuntimeException;

final class TeamInvitationAlreadySentException extends RuntimeException implements ProvidesFieldError
{
    private function __construct(string $message)
    {
        parent::__construct($message);
    }

    public static function make(string $email): self
    {
        return new self(sprintf('A pending invitation already exists for %s.', $email));
    }

    public function field(): string
    {
        return 'email';
    }

    public function userMessage(): string
    {
        return trans('An invitation has already been sent to this email address.');
    }
}
