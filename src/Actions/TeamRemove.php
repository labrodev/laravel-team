<?php

declare(strict_types=1);

namespace Labrodev\Team\Actions;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Labrodev\Team\Contracts\TeamMember;
use Labrodev\Team\Data\TeamRemoveData;
use Labrodev\Team\Exceptions\TeamNameMismatchException;
use Labrodev\Team\Models\Team;

final readonly class TeamRemove
{
    public function __invoke(Team $team, Model&TeamMember $user, TeamRemoveData $teamRemoveData): void
    {
        if ($teamRemoveData->name !== $team->name) {
            throw TeamNameMismatchException::make($team);
        }

        DB::transaction(function () use ($team): void {
            $team->invitations()->delete();
            $team->delete();
        });
    }
}
