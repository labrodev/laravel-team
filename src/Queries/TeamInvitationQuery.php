<?php

declare(strict_types=1);

namespace Labrodev\Team\Queries;

use Illuminate\Database\Eloquent\Builder;
use Labrodev\Team\Models\TeamInvitation;

final class TeamInvitationQuery
{
    /**
     * @return Builder<TeamInvitation>
     */
    public function forTeam(int $teamId): Builder
    {
        return TeamInvitation::query()->where('team_id', $teamId);
    }

    /**
     * @return Builder<TeamInvitation>
     */
    public function pendingForTeam(int $teamId): Builder
    {
        return $this->forTeam($teamId)
            ->whereNull('accepted_at')
            ->where(function (Builder $query): void {
                $query->whereNull('expires_at')
                    ->orWhere('expires_at', '>', now());
            });
    }

    /**
     * @return Builder<TeamInvitation>
     */
    public function pendingForTeamAndEmail(int $teamId, string $email): Builder
    {
        return $this->pendingForTeam($teamId)
            ->whereRaw('LOWER(email) = ?', [strtolower($email)]);
    }

    /**
     * @return Builder<TeamInvitation>
     */
    public function notAcceptedForTeam(int $teamId): Builder
    {
        return $this->forTeam($teamId)->whereNull('accepted_at');
    }
}
