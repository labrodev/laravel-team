<?php

declare(strict_types=1);

use Labrodev\Team\Actions\TeamForceRemove;
use Labrodev\Team\Enums\TeamRole;
use Labrodev\Team\Models\SubscriptionPlan;
use Labrodev\Team\Models\Team;
use Labrodev\Team\Models\TeamInvitation;

test('it hard-deletes the team and cascades invitations, plan snapshot and detaches users', function () {
    $owner = makeUserWithTeam('Condemned Team');
    $team = teamOf($owner);
    $member = addTeamMember($team, teamRole: TeamRole::Member);
    makeTeamInvitation(team: $team, inviter: $owner);

    $teamId = $team->id;
    $team->delete();

    app(TeamForceRemove::class)($team);

    expect(Team::withTrashed()->whereKey($teamId)->exists())->toBeFalse()
        ->and(TeamInvitation::query()->where('team_id', $teamId)->count())->toBe(0)
        ->and(SubscriptionPlan::query()->where('team_id', $teamId)->count())->toBe(0)
        // users.team_id is nullOnDelete, so members are detached rather than deleted.
        ->and($member->refresh()->team_id)->toBeNull();
});
