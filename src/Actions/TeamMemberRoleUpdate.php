<?php

declare(strict_types=1);

namespace Labrodev\Team\Actions;

use Illuminate\Database\Eloquent\Model;
use Labrodev\Team\Contracts\TeamMember;
use Labrodev\Team\Data\TeamMemberRoleUpdateData;

final readonly class TeamMemberRoleUpdate
{
    public function __invoke(
        Model&TeamMember $user,
        TeamMemberRoleUpdateData $teamMemberRoleUpdateData,
    ): void {
        $user->changeTeamRole($teamMemberRoleUpdateData->role);
    }
}
