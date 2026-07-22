<?php

declare(strict_types=1);

use Labrodev\Team\Actions\TeamUpdate;
use Labrodev\Team\Data\TeamUpdateData;
use Labrodev\Team\Models\Team;

test('it renames the team', function () {
    $owner = makeUserWithTeam('Old Name');
    $team = teamOf($owner);

    $previousUuid = $team->uuid;

    $updatedTeam = app(TeamUpdate::class)(
        team: $team,
        teamUpdateData: new TeamUpdateData(name: 'Fresh Name'),
    );

    expect($updatedTeam)->toBeInstanceOf(Team::class)
        ->and($updatedTeam->name)->toBe('Fresh Name')
        ->and($updatedTeam->uuid)->toBe($previousUuid)
        ->and($team->refresh()->name)->toBe('Fresh Name');
});
