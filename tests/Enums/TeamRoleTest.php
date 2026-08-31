<?php

declare(strict_types=1);

use Labrodev\Team\Enums\TeamPermission;
use Labrodev\Team\Enums\TeamRole;

test('the owner holds every permission', function () {
    expect(TeamRole::Owner->permissions())->toEqualCanonicalizing(TeamPermission::cases());
});

test('an admin manages the team, its invitations and its members, but not billing-adjacent ownership', function () {
    expect(TeamRole::Admin->permissions())->toEqualCanonicalizing([
        TeamPermission::UpdateTeam,
        TeamPermission::RemoveMember,
        TeamPermission::CreateInvitation,
        TeamPermission::CancelInvitation,
    ]);
})->note('Deleting the team and changing a member\'s role stay with the single owner; removing a member is routine enough that gating it on one person would strand the team.');

test('a member holds no team-administration permission', function () {
    expect(TeamRole::Member->permissions())->toBe([]);
});

test('hasPermission answers from the role permission set', function (TeamRole $teamRole, TeamPermission $teamPermission, bool $expected) {
    expect($teamRole->hasPermission($teamPermission))->toBe($expected);
})->with([
    'owner deletes the team' => [TeamRole::Owner, TeamPermission::DeleteTeam, true],
    'admin removes a member' => [TeamRole::Admin, TeamPermission::RemoveMember, true],
    'admin cannot delete the team' => [TeamRole::Admin, TeamPermission::DeleteTeam, false],
    'admin cannot change a role' => [TeamRole::Admin, TeamPermission::UpdateMember, false],
    'member cannot invite' => [TeamRole::Member, TeamPermission::CreateInvitation, false],
]);

test('roles are ordered owner over admin over member', function () {
    expect(TeamRole::Owner->isAtLeast(TeamRole::Admin))->toBeTrue()
        ->and(TeamRole::Admin->isAtLeast(TeamRole::Member))->toBeTrue()
        ->and(TeamRole::Member->isAtLeast(TeamRole::Admin))->toBeFalse();
});

test('only owner is excluded from the assignable roles', function () {
    expect(TeamRole::assignable())->toBe([
        ['value' => 'admin', 'label' => 'Admin'],
        ['value' => 'member', 'label' => 'Member'],
    ]);
});
