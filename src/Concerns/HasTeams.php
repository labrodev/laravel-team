<?php

declare(strict_types=1);

namespace Labrodev\Team\Concerns;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Labrodev\Team\Enums\TeamPermission;
use Labrodev\Team\Enums\TeamRole;
use Labrodev\Team\Models\Team;
use Labrodev\Team\Support\ConfiguredTeam;

/**
 * Satisfies the Labrodev\Team\Contracts\TeamMember contract on the
 * application's user model. A user belongs to exactly one team.
 */
trait HasTeams
{
    /**
     * @return BelongsTo<Team, $this>
     */
    public function team(): BelongsTo
    {
        $teamModel = ConfiguredTeam::modelClass();

        return $this->belongsTo($teamModel, 'team_id');
    }

    public function belongsToTeam(Team $team): bool
    {
        return $this->team_id === $team->id;
    }

    public function ownsTeam(Team $team): bool
    {
        return $this->belongsToTeam($team) && $this->teamRole() === TeamRole::Owner;
    }

    public function teamRole(): ?TeamRole
    {
        return $this->team_role;
    }

    public function hasTeamPermission(Team $team, TeamPermission $teamPermission): bool
    {
        return $this->belongsToTeam($team)
            && ($this->teamRole()?->hasPermission($teamPermission) ?? false);
    }

    public function joinTeam(Team $team, TeamRole $teamRole): void
    {
        $this->team_id = $team->id;
        $this->team_role = $teamRole;
        $this->save();
        $this->setRelation('team', $team);
    }

    public function leaveTeam(): void
    {
        $this->team_id = null;
        $this->team_role = null;
        $this->save();
        $this->unsetRelation('team');
    }

    public function hasTeam(): bool
    {
        return $this->team_id !== null;
    }

    public function changeTeamRole(TeamRole $teamRole): void
    {
        $this->team_role = $teamRole;
        $this->save();
    }
}
