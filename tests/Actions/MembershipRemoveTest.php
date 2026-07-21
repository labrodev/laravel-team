<?php

declare(strict_types=1);

use Labrodev\Team\Actions\MembershipRemove;
use Labrodev\Team\Enums\TeamRole;
use Labrodev\Team\Exceptions\TeamOwnerCannotBeRemovedException;
use Labrodev\Team\Queries\MembershipQuery;

test('it refuses to remove the owner membership', function () {
    $owner = makeUserWithTeam();
    $team = teamOf($owner);
    $ownerMembership = app(MembershipQuery::class)
        ->forTeamAndUser($team->id, (int) $owner->getKey())
        ->firstOrFail();

    expect(fn () => app(MembershipRemove::class)(membership: $ownerMembership))
        ->toThrow(function (TeamOwnerCannotBeRemovedException $exception): void {
            expect($exception->userMessage())->toBe('The team owner cannot be removed.');
        });

    expect(app(MembershipQuery::class)->forTeamAndUser($team->id, (int) $owner->getKey())->exists())->toBeTrue();
});

test('it removes a member and their current team falls back', function () {
    $owner = makeUserWithTeam('Shared Team');
    $team = teamOf($owner);
    $member = makeUserWithTeam('Member Home');
    $memberHomeTeamId = $member->current_team_id;
    $membership = addTeamMember($team, $member);
    $member->switchTeam($team);

    app(MembershipRemove::class)(membership: $membership);

    expect(app(MembershipQuery::class)->forTeamAndUser($team->id, (int) $member->getKey())->exists())->toBeFalse()
        ->and($member->refresh()->current_team_id)->toBe($memberHomeTeamId);
});

test('it keeps the current team when the removed membership is not the current one', function () {
    $owner = makeUserWithTeam('Shared Team');
    $team = teamOf($owner);
    $member = makeUserWithTeam('Member Home');
    $memberHomeTeamId = $member->current_team_id;
    $membership = addTeamMember($team, $member, TeamRole::Admin);

    app(MembershipRemove::class)(membership: $membership);

    expect(app(MembershipQuery::class)->forTeamAndUser($team->id, (int) $member->getKey())->exists())->toBeFalse()
        ->and($member->refresh()->current_team_id)->toBe($memberHomeTeamId);
});
