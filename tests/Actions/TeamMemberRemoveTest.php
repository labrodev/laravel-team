<?php

declare(strict_types=1);

use Labrodev\Team\Actions\TeamMemberRemove;
use Labrodev\Team\Enums\TeamRole;
use Labrodev\Team\Exceptions\TeamOwnerCannotBeRemovedException;

test('it refuses to remove the team owner', function () {
    $owner = makeUserWithTeam();

    expect(fn () => app(TeamMemberRemove::class)(user: $owner))
        ->toThrow(function (TeamOwnerCannotBeRemovedException $exception): void {
            expect($exception->userMessage())->toBe('The team owner cannot be removed.');
        });

    expect($owner->refresh()->team_id)->not->toBeNull()
        ->and($owner->teamRole())->toBe(TeamRole::Owner);
});

test('it removes a member, leaving them team-less', function () {
    $owner = makeUserWithTeam('Shared Team');
    $team = teamOf($owner);
    $member = addTeamMember($team, teamRole: TeamRole::Member);

    app(TeamMemberRemove::class)(user: $member);

    expect($member->refresh()->team_id)->toBeNull()
        ->and($member->team_role)->toBeNull();
});
