<?php

declare(strict_types=1);

namespace Labrodev\Team\Actions;

use Illuminate\Support\Facades\DB;
use Labrodev\Team\Exceptions\TeamOwnerCannotBeRemovedException;
use Labrodev\Team\Models\Membership;
use Labrodev\Team\Rules\MembershipRule;

final readonly class MembershipRemove
{
    public function __invoke(Membership $membership): void
    {
        if (! MembershipRule::canBeRemoved($membership)) {
            throw TeamOwnerCannotBeRemovedException::make($membership);
        }

        $team = $membership->team;
        $user = $membership->user;

        DB::transaction(function () use ($membership): void {
            $membership->delete();
        });

        if ($user->isCurrentTeam($team)) {
            $fallbackTeam = $user->fallbackTeam($team);

            if ($fallbackTeam) {
                $user->switchTeam($fallbackTeam);
            }
        }
    }
}
