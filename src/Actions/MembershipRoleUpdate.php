<?php

declare(strict_types=1);

namespace Labrodev\Team\Actions;

use Labrodev\Team\Data\MembershipRoleUpdateData;
use Labrodev\Team\Models\Membership;

final readonly class MembershipRoleUpdate
{
    public function __invoke(
        Membership $membership,
        MembershipRoleUpdateData $membershipRoleUpdateData,
    ): Membership {
        $membership->role = $membershipRoleUpdateData->role;
        $membership->save();

        return $membership;
    }
}
