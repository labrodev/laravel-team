<?php

declare(strict_types=1);

namespace Labrodev\Team\Exceptions;

use Labrodev\Team\Contracts\ProvidesFlashError;
use Labrodev\Team\Models\Membership;
use RuntimeException;

final class TeamOwnerCannotBeRemovedException extends RuntimeException implements ProvidesFlashError
{
    private function __construct(string $message)
    {
        parent::__construct($message);
    }

    public static function make(Membership $membership): self
    {
        return new self(sprintf('Membership %d is the team owner and cannot be removed.', $membership->id));
    }

    public function userMessage(): string
    {
        return trans('The team owner cannot be removed.');
    }
}
