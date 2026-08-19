<?php

declare(strict_types=1);

namespace Labrodev\Team\Rules;

use Illuminate\Database\Eloquent\Model;
use Labrodev\Team\Contracts\TeamMember;
use Labrodev\Team\Enums\TeamRole;

final class TeamMemberRule
{
    public static function isOwner(Model&TeamMember $user): bool
    {
        return $user->teamRole() === TeamRole::Owner;
    }

    public static function canBeRemoved(Model&TeamMember $user): bool
    {
        return ! self::isOwner($user);
    }
}
