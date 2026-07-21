<?php

declare(strict_types=1);

namespace Labrodev\Team\Rules;

use Illuminate\Database\Eloquent\Model;
use Labrodev\Team\Contracts\TeamMember;
use Labrodev\Team\Models\Team;
use Labrodev\Team\Models\TeamInvitation;
use Labrodev\Team\Queries\TeamInvitationQuery;

final class TeamInvitationRule
{
    public static function emailBelongsToMember(Team $team, string $email): bool
    {
        return $team->members()
            ->whereRaw('LOWER(email) = ?', [strtolower($email)])
            ->exists();
    }

    public static function emailHasPendingInvitation(Team $team, string $email): bool
    {
        return resolve(TeamInvitationQuery::class)
            ->pendingForTeamAndEmail($team->id, $email)
            ->exists();
    }

    public static function isAccepted(TeamInvitation $teamInvitation): bool
    {
        return $teamInvitation->accepted_at !== null;
    }

    public static function isExpired(TeamInvitation $teamInvitation): bool
    {
        return $teamInvitation->expires_at !== null && $teamInvitation->expires_at->isPast();
    }

    public static function isPending(TeamInvitation $teamInvitation): bool
    {
        return ! self::isAccepted($teamInvitation) && ! self::isExpired($teamInvitation);
    }

    public static function belongsToUser(TeamInvitation $teamInvitation, Model&TeamMember $user): bool
    {
        return strtolower($teamInvitation->email) === strtolower((string) $user->getAttribute('email'));
    }
}
