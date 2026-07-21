<?php

declare(strict_types=1);

namespace Labrodev\Team\Queries;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Labrodev\Team\Models\Team;

final class TeamQuery
{
    /**
     * @return Builder<Team>
     */
    public function all(): Builder
    {
        return Team::query();
    }

    /**
     * @return Builder<Team>
     */
    public function trashedBefore(Carbon $carbon): Builder
    {
        return Team::onlyTrashed()->where('deleted_at', '<=', $carbon);
    }

    /**
     * @return Builder<Team>
     */
    public function lockedById(int $teamId): Builder
    {
        return Team::query()
            ->whereKey($teamId)
            ->lockForUpdate();
    }
}
