<?php

declare(strict_types=1);

namespace Labrodev\Team\Actions;

use Illuminate\Database\Eloquent\Model;
use Labrodev\Team\Contracts\TeamMember;
use Labrodev\Team\Exceptions\TeamOwnerCannotBeRemovedException;
use Labrodev\Team\Rules\TeamMemberRule;

final readonly class TeamMemberRemove
{
    public function __invoke(Model&TeamMember $user): void
    {
        if (! TeamMemberRule::canBeRemoved($user)) {
            throw TeamOwnerCannotBeRemovedException::make($user);
        }

        $user->leaveTeam();
    }
}
