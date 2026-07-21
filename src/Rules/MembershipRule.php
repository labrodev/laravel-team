<?php

declare(strict_types=1);

namespace Labrodev\Team\Rules;

use Labrodev\Team\Enums\TeamRole;
use Labrodev\Team\Models\Membership;

final class MembershipRule
{
    public static function isOwner(Membership $membership): bool
    {
        return $membership->role === TeamRole::Owner;
    }

    public static function canBeRemoved(Membership $membership): bool
    {
        return ! self::isOwner($membership);
    }
}
