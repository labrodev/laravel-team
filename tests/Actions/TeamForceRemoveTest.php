<?php

declare(strict_types=1);

use Labrodev\Team\Actions\TeamForceRemove;
use Labrodev\Team\Models\Membership;
use Labrodev\Team\Models\SubscriptionPlan;
use Labrodev\Team\Models\Team;
use Labrodev\Team\Models\TeamInvitation;

test('it hard-deletes the team and cascades memberships, invitations and the plan snapshot', function () {
    $owner = makeUserWithTeam('Condemned Team');
    $team = teamOf($owner);
    addTeamMember($team, makeUser(name: 'Member'));
    makeTeamInvitation(team: $team, inviter: $owner);

    $teamId = $team->id;
    $team->delete();

    app(TeamForceRemove::class)($team);

    expect(Team::withTrashed()->whereKey($teamId)->exists())->toBeFalse()
        ->and(Membership::query()->where('team_id', $teamId)->count())->toBe(0)
        ->and(TeamInvitation::query()->where('team_id', $teamId)->count())->toBe(0)
        ->and(SubscriptionPlan::query()->where('team_id', $teamId)->count())->toBe(0);
});
