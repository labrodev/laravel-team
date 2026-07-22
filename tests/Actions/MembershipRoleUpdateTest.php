<?php

declare(strict_types=1);

use Labrodev\Team\Actions\MembershipRoleUpdate;
use Labrodev\Team\Data\MembershipRoleUpdateData;
use Labrodev\Team\Enums\TeamRole;

test('it updates the membership role', function () {
    $owner = makeUserWithTeam();
    $team = teamOf($owner);
    $member = makeUser(name: 'Member');
    $membership = addTeamMember($team, $member, TeamRole::Member);

    $updatedMembership = app(MembershipRoleUpdate::class)(
        membership: $membership,
        membershipRoleUpdateData: new MembershipRoleUpdateData(role: TeamRole::Admin),
    );

    expect($updatedMembership->role)->toBe(TeamRole::Admin)
        ->and($membership->refresh()->role)->toBe(TeamRole::Admin)
        ->and($member->teamRole($team))->toBe(TeamRole::Admin);
});
