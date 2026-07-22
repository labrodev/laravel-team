<?php

declare(strict_types=1);

namespace Labrodev\Team\Rules;

use Labrodev\Team\Models\Team;

final class TeamRule
{
    public static function canBeDeleted(Team $team): bool
    {
        return true;
    }
}
