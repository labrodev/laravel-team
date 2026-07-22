<?php

declare(strict_types=1);

namespace Labrodev\Team\Actions;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Labrodev\Team\Contracts\TeamMember;
use Labrodev\Team\Exceptions\TeamInvitationAlreadyAcceptedException;
use Labrodev\Team\Exceptions\TeamInvitationEmailMismatchException;
use Labrodev\Team\Exceptions\TeamInvitationExpiredException;
use Labrodev\Team\Models\Membership;
use Labrodev\Team\Models\TeamInvitation;
use Labrodev\Team\Queries\MembershipQuery;
use Labrodev\Team\Rules\TeamInvitationRule;

final readonly class TeamInvitationAcceptedStatusUpdate
{
    public function __construct(
        private MembershipQuery $membershipQuery,
    ) {}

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

        DB::transaction(function () use ($teamInvitation, $user): void {
            $team = $teamInvitation->team;

            $membershipExists = $this->membershipQuery
                ->forTeamAndUser($team->id, (int) $user->getKey())
                ->exists();

            if (! $membershipExists) {
                $membership = new Membership;
                $membership->team_id = $team->id;
                $membership->user_id = (int) $user->getKey();
                $membership->role = $teamInvitation->role;
                $membership->save();
            }

            $teamInvitation->accepted_at = now();
            $teamInvitation->save();

            $user->switchTeam($team);
        });
    }
}
