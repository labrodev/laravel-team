<?php

declare(strict_types=1);

namespace Labrodev\Team\Contracts;

use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Labrodev\Team\Enums\TeamPermission;
use Labrodev\Team\Enums\TeamRole;
use Labrodev\Team\Models\Team;

/**
 * The team-side surface of the application's user model. Satisfied by the
 * Labrodev\Team\Concerns\HasTeams trait.
 */
interface TeamMember
{
    /**
     * @return BelongsTo<Team, covariant Model>
     */
    public function currentTeam(): BelongsTo;

    /**
     * @return Collection<int, Team>
     */
    public function teams(): Collection;

    public function belongsToTeam(Team $team): bool;

    public function ownsTeam(Team $team): bool;

    public function isCurrentTeam(Team $team): bool;

    public function switchTeam(Team $team): bool;

    public function fallbackTeam(?Team $excluding = null): ?Team;

    public function teamRole(Team $team): ?TeamRole;

    public function hasTeamPermission(Team $team, TeamPermission $teamPermission): bool;
}
