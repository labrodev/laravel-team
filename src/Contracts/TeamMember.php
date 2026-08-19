<?php

declare(strict_types=1);

namespace Labrodev\Team\Contracts;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Labrodev\Team\Enums\TeamPermission;
use Labrodev\Team\Enums\TeamRole;
use Labrodev\Team\Models\Team;

/**
 * The team-side surface of the application's user model. Satisfied by the
 * Labrodev\Team\Concerns\HasTeams trait. A user belongs to exactly one team.
 */
interface TeamMember
{
    /**
     * @return BelongsTo<Team, covariant Model>
     */
    public function team(): BelongsTo;

    public function belongsToTeam(Team $team): bool;

    public function ownsTeam(Team $team): bool;

    public function teamRole(): ?TeamRole;

    public function hasTeamPermission(Team $team, TeamPermission $teamPermission): bool;

    public function joinTeam(Team $team, TeamRole $teamRole): void;

    public function leaveTeam(): void;

    public function hasTeam(): bool;

    public function changeTeamRole(TeamRole $teamRole): void;
}
