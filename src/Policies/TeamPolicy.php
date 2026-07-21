<?php

declare(strict_types=1);

namespace Labrodev\Team\Policies;

use Labrodev\Team\Contracts\TeamMember;
use Labrodev\Team\Enums\TeamPermission;
use Labrodev\Team\Models\Team;

final class TeamPolicy
{
    public const string PERMISSION_VIEW_ANY = 'viewAny';

    public const string PERMISSION_VIEW = 'view';

    public const string PERMISSION_CREATE = 'create';

    public const string PERMISSION_UPDATE = 'update';

    public const string PERMISSION_DELETE = 'delete';

    public const string PERMISSION_ADD_MEMBER = 'addMember';

    public const string PERMISSION_UPDATE_MEMBER = 'updateMember';

    public const string PERMISSION_REMOVE_MEMBER = 'removeMember';

    public const string PERMISSION_INVITE_MEMBER = 'inviteMember';

    public const string PERMISSION_CANCEL_INVITATION = 'cancelInvitation';

    public const string PERMISSION_MANAGE_BILLING = 'manageBilling';

    public function viewAny(?TeamMember $user): bool
    {
        return $user !== null;
    }

    public function view(?TeamMember $user, Team $team): bool
    {
        return $user !== null && $user->belongsToTeam($team);
    }

    public function create(?TeamMember $user): bool
    {
        return $user !== null;
    }

    public function update(?TeamMember $user, Team $team): bool
    {
        return $user !== null && $user->hasTeamPermission(team: $team, teamPermission: TeamPermission::UpdateTeam);
    }

    public function addMember(?TeamMember $user, Team $team): bool
    {
        return $user !== null && $user->hasTeamPermission(team: $team, teamPermission: TeamPermission::AddMember);
    }

    public function updateMember(?TeamMember $user, Team $team): bool
    {
        return $user !== null && $user->hasTeamPermission(team: $team, teamPermission: TeamPermission::UpdateMember);
    }

    public function removeMember(?TeamMember $user, Team $team): bool
    {
        return $user !== null && $user->hasTeamPermission(team: $team, teamPermission: TeamPermission::RemoveMember);
    }

    public function inviteMember(?TeamMember $user, Team $team): bool
    {
        return $user !== null && $user->hasTeamPermission(team: $team, teamPermission: TeamPermission::CreateInvitation);
    }

    public function cancelInvitation(?TeamMember $user, Team $team): bool
    {
        return $user !== null && $user->hasTeamPermission(team: $team, teamPermission: TeamPermission::CancelInvitation);
    }

    public function manageBilling(?TeamMember $user, Team $team): bool
    {
        return $user !== null
            && $user->isCurrentTeam($team)
            && $user->ownsTeam($team);
    }

    public function delete(?TeamMember $user, Team $team): bool
    {
        return $user !== null && $user->hasTeamPermission(team: $team, teamPermission: TeamPermission::DeleteTeam);
    }
}
