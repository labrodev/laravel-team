<?php

declare(strict_types=1);

use Labrodev\Team\Actions\TeamCreate;
use Labrodev\Team\Actions\TeamRemove;
use Labrodev\Team\Data\TeamCreateData;
use Labrodev\Team\Data\TeamRemoveData;
use Labrodev\Team\Exceptions\TeamNameMismatchException;
use Labrodev\Team\Models\Membership;
use Labrodev\Team\Models\Team;
use Labrodev\Team\Models\TeamInvitation;

test('it soft-deletes the team together with its memberships and invitations', function () {
    $owner = makeUserWithTeam('Doomed Team');
    $team = teamOf($owner);
    addTeamMember($team, makeUser(name: 'Member'));
    makeTeamInvitation(team: $team, inviter: $owner);

    app(TeamRemove::class)(
        team: $team,
        user: $owner,
        teamRemoveData: new TeamRemoveData(name: 'Doomed Team'),
    );

    expect(Team::query()->whereKey($team->id)->exists())->toBeFalse()
        ->and(Team::withTrashed()->whereKey($team->id)->exists())->toBeTrue()
        ->and(Membership::query()->where('team_id', $team->id)->count())->toBe(0)
        ->and(TeamInvitation::query()->where('team_id', $team->id)->count())->toBe(0);
});

test('it rejects a mismatching confirmation name and keeps the team intact', function () {
    $owner = makeUserWithTeam('Precious Team');
    $team = teamOf($owner);

    expect(fn () => app(TeamRemove::class)(
        team: $team,
        user: $owner,
        teamRemoveData: new TeamRemoveData(name: 'Wrong Name'),
    ))->toThrow(function (TeamNameMismatchException $exception): void {
        expect($exception->userMessage())->toBe('The team name does not match.');
    });

    expect(Team::query()->whereKey($team->id)->exists())->toBeTrue()
        ->and(Membership::query()->where('team_id', $team->id)->count())->toBe(1);
});

test('the actor falls back to another team when removing the current one', function () {
    $owner = makeUserWithTeam('Alpha Team');
    $alphaTeamId = $owner->current_team_id;

    app(TeamCreate::class)(
        user: $owner,
        teamCreateData: new TeamCreateData(name: 'Zeta Team'),
    );
    $owner->refresh();
    $zetaTeam = teamOf($owner);

    expect($owner->current_team_id)->toBe($zetaTeam->id)
        ->and($zetaTeam->id)->not->toBe($alphaTeamId);

    app(TeamRemove::class)(
        team: $zetaTeam,
        user: $owner,
        teamRemoveData: new TeamRemoveData(name: 'Zeta Team'),
    );

    expect($owner->refresh()->current_team_id)->toBe($alphaTeamId);
});

test('the actor keeps the current team when removing a non-current team', function () {
    $owner = makeUserWithTeam('Home Team');
    $homeTeam = teamOf($owner);

    app(TeamCreate::class)(
        user: $owner,
        teamCreateData: new TeamCreateData(name: 'Side Team'),
    );
    $owner->refresh();
    $sideTeam = teamOf($owner);
    $owner->switchTeam($homeTeam);

    app(TeamRemove::class)(
        team: $sideTeam,
        user: $owner,
        teamRemoveData: new TeamRemoveData(name: 'Side Team'),
    );

    expect($owner->refresh()->current_team_id)->toBe($homeTeam->id);
});

test('other members currently on the team fall back to their own teams', function () {
    $owner = makeUserWithTeam('Shared Team');
    $sharedTeam = teamOf($owner);
    $member = makeUserWithTeam('Member Home');
    $memberHomeTeamId = $member->current_team_id;
    addTeamMember($sharedTeam, $member);
    $member->switchTeam($sharedTeam);

    app(TeamRemove::class)(
        team: $sharedTeam,
        user: $owner,
        teamRemoveData: new TeamRemoveData(name: 'Shared Team'),
    );

    expect($member->refresh()->current_team_id)->toBe($memberHomeTeamId);
});
