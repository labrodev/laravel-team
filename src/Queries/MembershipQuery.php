<?php

declare(strict_types=1);

namespace Labrodev\Team\Queries;

use Illuminate\Database\Eloquent\Builder;
use Labrodev\Team\Models\Membership;

final class MembershipQuery
{
    /**
     * @return Builder<Membership>
     */
    public function forTeam(int $teamId): Builder
    {
        return Membership::query()->where('team_id', $teamId);
    }

    /**
     * @return Builder<Membership>
     */
    public function forTeamAndUser(int $teamId, int $userId): Builder
    {
        return $this->forTeam($teamId)->where('user_id', $userId);
    }
}
