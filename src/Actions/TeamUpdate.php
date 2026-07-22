<?php

declare(strict_types=1);

namespace Labrodev\Team\Actions;

use Illuminate\Support\Facades\DB;
use Labrodev\Team\Data\TeamUpdateData;
use Labrodev\Team\Models\Team;
use Labrodev\Team\Queries\TeamQuery;

final readonly class TeamUpdate
{
    public function __construct(
        private TeamQuery $teamQuery,
    ) {}

    public function __invoke(Team $team, TeamUpdateData $teamUpdateData): Team
    {
        return DB::transaction(function () use ($team, $teamUpdateData): Team {
            $lockedTeam = $this->teamQuery->lockedById($team->id)->firstOrFail();

            $lockedTeam->name = $teamUpdateData->name;
            $lockedTeam->save();

            return $lockedTeam;
        });
    }
}
