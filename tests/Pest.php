<?php

declare(strict_types=1);

use Carbon\CarbonInterface;
use Illuminate\Support\Str;
use Labrodev\Team\Actions\TeamCreate;
use Labrodev\Team\Data\TeamCreateData;
use Labrodev\Team\Enums\TeamRole;
use Labrodev\Team\Models\Membership;
use Labrodev\Team\Models\Team;
use Labrodev\Team\Models\TeamInvitation;
use Labrodev\Team\Tests\Fixtures\User;
use Labrodev\Team\Tests\TestCase;

pest()->extend(TestCase::class)->in(__DIR__);

function makeUser(string $name = 'Owner', ?string $email = null): User
{
    $user = new User;
    $user->name = $name;
    $user->email = $email ?? fake()->unique()->safeEmail();
    $user->password = 'secret-password';
    $user->save();

    return $user;
}

/**
 * A user with a team created through the real TeamCreate action, so invariants
 * (owner membership, plan snapshot, current team) hold.
 */
function makeUserWithTeam(string $teamName = 'Acme'): User
{
    $user = makeUser();

    app(TeamCreate::class)(
        user: $user,
        teamCreateData: new TeamCreateData(name: $teamName),
    );

    return $user->refresh();
}

function teamOf(User $user): Team
{
    /** @var Team $team */
    $team = $user->currentTeam;

    return $team;
}

function addTeamMember(Team $team, User $user, TeamRole $teamRole = TeamRole::Member): Membership
{
    $membership = new Membership;
    $membership->team_id = $team->id;
    $membership->user_id = (int) $user->getKey();
    $membership->role = $teamRole;
    $membership->save();

    return $membership;
}

/**
 * Raw invitation row for state-based tests (expired/accepted variants); use the
 * TeamInvitationCreate action when testing creation behaviour.
 */
function makeTeamInvitation(
    Team $team,
    User $inviter,
    string $email = 'invitee@example.com',
    TeamRole $teamRole = TeamRole::Member,
    ?CarbonInterface $expiresAt = null,
    ?CarbonInterface $acceptedAt = null,
): TeamInvitation {
    $teamInvitation = new TeamInvitation;
    $teamInvitation->code = Str::random(64);
    $teamInvitation->team_id = $team->id;
    $teamInvitation->email = $email;
    $teamInvitation->role = $teamRole;
    $teamInvitation->invited_by = (int) $inviter->getKey();
    $teamInvitation->setAttribute('expires_at', $expiresAt ?? now()->addDays(7));
    $teamInvitation->setAttribute('accepted_at', $acceptedAt);
    $teamInvitation->save();

    return $teamInvitation;
}
