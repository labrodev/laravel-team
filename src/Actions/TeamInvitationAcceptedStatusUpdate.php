<?php

declare(strict_types=1);

namespace Labrodev\Team\Actions;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Labrodev\Team\Contracts\TeamMember;
use Labrodev\Team\Exceptions\TeamInvitationAlreadyAcceptedException;
use Labrodev\Team\Exceptions\TeamInvitationEmailMismatchException;
use Labrodev\Team\Exceptions\TeamInvitationExpiredException;
use Labrodev\Team\Exceptions\UserAlreadyInTeamException;
use Labrodev\Team\Models\TeamInvitation;
use Labrodev\Team\Rules\TeamInvitationRule;

final readonly class TeamInvitationAcceptedStatusUpdate
{
    public function __invoke(TeamInvitation $teamInvitation, Model&TeamMember $user): void
    {
        if (TeamInvitationRule::isAccepted($teamInvitation)) {
            throw TeamInvitationAlreadyAcceptedException::make($teamInvitation);
        }

        if (TeamInvitationRule::isExpired($teamInvitation)) {
            throw TeamInvitationExpiredException::make($teamInvitation);
        }

        if (! TeamInvitationRule::belongsToUser(teamInvitation: $teamInvitation, user: $user)) {
            throw TeamInvitationEmailMismatchException::make(teamInvitation: $teamInvitation, user: $user);
        }

        // One team per user: a user who already belongs to a team cannot accept
        // an invitation into a second one.
        if ($user->hasTeam()) {
            throw UserAlreadyInTeamException::make($user);
        }

        DB::transaction(function () use ($teamInvitation, $user): void {
            $user->joinTeam($teamInvitation->team, $teamInvitation->role);

            $teamInvitation->accepted_at = now();
            $teamInvitation->save();
        });
    }
}
