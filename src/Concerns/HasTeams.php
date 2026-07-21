<?php

declare(strict_types=1);

namespace Labrodev\Team\Concerns;

use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;
use Labrodev\Team\Enums\TeamPermission;
use Labrodev\Team\Enums\TeamRole;
use Labrodev\Team\Models\Membership;
use Labrodev\Team\Models\Team;
use Labrodev\Team\Support\ConfiguredTeam;

/**
 * Satisfies the Labrodev\Team\Contracts\TeamMember contract on the
 * application's user model.
 */
trait HasTeams
{
    /**
     * The relation behind teams(); use it for further query constraints.
     *
     * @return BelongsToMany<Team, $this>
     */
    public function memberTeams(): BelongsToMany
    {
        $teamModel = ConfiguredTeam::modelClass();

        return $this->belongsToMany($teamModel, 'team_members', 'user_id', 'team_id')
            ->withPivot(['role'])
            ->withTimestamps();
    }

    /**
     * @return Collection<int, Team>
     */
    public function teams(): Collection
    {
        return $this->memberTeams()->get();
    }

    /**
     * @return HasManyThrough<Team, Membership, $this>
     */
    public function ownedTeams(): HasManyThrough
    {
        $teamModel = ConfiguredTeam::modelClass();

        return $this->hasManyThrough(
            $teamModel,
            Membership::class,
            'user_id',
            'id',
            'id',
            'team_id',
        )->where('team_members.role', TeamRole::Owner->value);
    }

    /**
     * @return HasMany<Membership, $this>
     */
    public function teamMemberships(): HasMany
    {
        return $this->hasMany(Membership::class, 'user_id');
    }

    /**
     * @return BelongsTo<Team, $this>
     */
    public function currentTeam(): BelongsTo
    {
        $teamModel = ConfiguredTeam::modelClass();

        return $this->belongsTo($teamModel, 'current_team_id');
    }

    public function switchTeam(Team $team): bool
    {
        if (! $this->belongsToTeam($team)) {
            return false;
        }

        $this->current_team_id = $team->id;
        $this->save();
        $this->setRelation('currentTeam', $team);

        return true;
    }

    public function belongsToTeam(Team $team): bool
    {
        return $this->memberTeams()->where('teams.id', $team->id)->exists();
    }

    public function isCurrentTeam(Team $team): bool
    {
        return $this->current_team_id === $team->id;
    }

    public function ownsTeam(Team $team): bool
    {
        return $this->teamRole($team) === TeamRole::Owner;
    }

    public function teamRole(Team $team): ?TeamRole
    {
        return $this->teamMemberships()
            ->where('team_id', $team->id)
            ->first()
            ?->role;
    }

    public function fallbackTeam(?Team $excluding = null): ?Team
    {
        $query = $this->memberTeams();

        if ($excluding instanceof Team) {
            $query->where('teams.id', '!=', $excluding->id);
        }

        return $query
            ->orderByRaw('LOWER(teams.name)')
            ->first();
    }

    public function hasTeamPermission(Team $team, TeamPermission $teamPermission): bool
    {
        return $this->teamRole($team)?->hasPermission($teamPermission) ?? false;
    }
}
