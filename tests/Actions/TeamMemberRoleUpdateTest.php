<?php

declare(strict_types=1);

use Labrodev\Team\Actions\TeamMemberRoleUpdate;
use Labrodev\Team\Data\TeamMemberRoleUpdateData;
use Labrodev\Team\Enums\TeamRole;

test('it updates the member role', function () {
    $owner = makeUserWithTeam();
    $team = teamOf($owner);
    $member = addTeamMember($team, teamRole: TeamRole::Member);

    app(TeamMemberRoleUpdate::class)(
        user: $member,
        teamMemberRoleUpdateData: new TeamMemberRoleUpdateData(role: TeamRole::Admin),
    );

    expect($member->refresh()->team_role)->toBe(TeamRole::Admin)
        ->and($member->teamRole())->toBe(TeamRole::Admin);
});
