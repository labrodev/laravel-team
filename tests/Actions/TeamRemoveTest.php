<?php

declare(strict_types=1);

use Labrodev\Team\Actions\TeamRemove;
use Labrodev\Team\Data\TeamRemoveData;
use Labrodev\Team\Exceptions\TeamNameMismatchException;
use Labrodev\Team\Models\Team;
use Labrodev\Team\Models\TeamInvitation;

test('it soft-deletes the team together with its invitations', function () {
    $owner = makeUserWithTeam('Doomed Team');
    $team = teamOf($owner);
    makeTeamInvitation(team: $team, inviter: $owner);

    app(TeamRemove::class)(
        team: $team,
        user: $owner,
        teamRemoveData: new TeamRemoveData(name: 'Doomed Team'),
    );

    expect(Team::query()->whereKey($team->id)->exists())->toBeFalse()
        ->and(Team::withTrashed()->whereKey($team->id)->exists())->toBeTrue()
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
        ->and($owner->refresh()->team_id)->toBe($team->id);
});
