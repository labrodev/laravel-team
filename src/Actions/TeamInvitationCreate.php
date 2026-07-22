<?php

declare(strict_types=1);

namespace Labrodev\Team\Actions;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Labrodev\Team\Contracts\TeamMember;
use Labrodev\Team\Data\TeamInvitationCreateData;
use Labrodev\Team\Exceptions\TeamInvitationAlreadySentException;
use Labrodev\Team\Exceptions\TeamMemberAlreadyExistsException;
use Labrodev\Team\Models\Team;
use Labrodev\Team\Models\TeamInvitation;
use Labrodev\Team\Rules\TeamInvitationRule;

final readonly class TeamInvitationCreate
{
    public function __invoke(
        Team $team,
        Model&TeamMember $inviter,
        TeamInvitationCreateData $teamInvitationCreateData,
    ): TeamInvitation {
        if (TeamInvitationRule::emailBelongsToMember(team: $team, email: $teamInvitationCreateData->email)) {
            throw TeamMemberAlreadyExistsException::make($teamInvitationCreateData->email);
        }

        if (TeamInvitationRule::emailHasPendingInvitation(team: $team, email: $teamInvitationCreateData->email)) {
            throw TeamInvitationAlreadySentException::make($teamInvitationCreateData->email);
        }

        return DB::transaction(function () use ($team, $inviter, $teamInvitationCreateData): TeamInvitation {
            $teamInvitation = new TeamInvitation;
            $teamInvitation->code = Str::random(64);
            $teamInvitation->team_id = $team->id;
            $teamInvitation->email = $teamInvitationCreateData->email;
            $teamInvitation->role = $teamInvitationCreateData->role;
            $teamInvitation->invited_by = (int) $inviter->getKey();
            $teamInvitation->expires_at = now()->addDays((int) config('team.invitation_expiry_days'));
            $teamInvitation->save();

            return $teamInvitation;
        });
    }
}
