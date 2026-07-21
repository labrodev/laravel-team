<?php

declare(strict_types=1);

namespace Labrodev\Team\Actions;

use Labrodev\Team\Models\Team;

final readonly class TeamForceRemove
{
    public function __invoke(Team $team): void
    {
        $team->forceDelete();
    }
}
