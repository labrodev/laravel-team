<?php

declare(strict_types=1);

namespace Labrodev\Team\Exceptions;

use Labrodev\Team\Contracts\ProvidesFlashError;
use Labrodev\Team\Models\TeamInvitation;
use RuntimeException;

final class TeamInvitationAlreadyAcceptedException extends RuntimeException implements ProvidesFlashError
{
    private function __construct(string $message)
    {
        parent::__construct($message);
    }

    public static function make(TeamInvitation $teamInvitation): self
    {
        return new self(sprintf('Invitation %s has already been accepted.', $teamInvitation->code));
    }

    public function userMessage(): string
    {
        return trans('This invitation has already been accepted.');
    }
}
