<?php

declare(strict_types=1);

namespace Labrodev\Team\Exceptions;

use Illuminate\Database\Eloquent\Model;
use Labrodev\Team\Contracts\ProvidesFlashError;
use Labrodev\Team\Contracts\TeamMember;
use Labrodev\Team\Models\TeamInvitation;
use RuntimeException;

final class TeamInvitationEmailMismatchException extends RuntimeException implements ProvidesFlashError
{
    private function __construct(string $message)
    {
        parent::__construct($message);
    }

    public static function make(TeamInvitation $teamInvitation, Model&TeamMember $user): self
    {
        return new self(sprintf(
            'Invitation %s was sent to a different email than user %s.',
            $teamInvitation->code,
            (string) $user->getAttribute('email'),
        ));
    }

    public function userMessage(): string
    {
        return trans('This invitation was sent to a different email address.');
    }
}
