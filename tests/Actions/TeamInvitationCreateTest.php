<?php

declare(strict_types=1);

use Labrodev\Team\Actions\TeamCreate;
use Labrodev\Team\Actions\TeamInvitationCreate;
use Labrodev\Team\Data\TeamCreateData;
use Labrodev\Team\Data\TeamInvitationCreateData;
use Labrodev\Team\Enums\TeamRole;
use Labrodev\Team\Exceptions\TeamInvitationAlreadySentException;
use Labrodev\Team\Exceptions\TeamMemberAlreadyExistsException;
use Labrodev\Team\Models\TeamInvitation;

test('it creates an invitation with a code and the configured expiry', function () {
    $this->freezeTime();

    $owner = makeUserWithTeam();
    $team = teamOf($owner);

    $teamInvitation = app(TeamInvitationCreate::class)(
        team: $team,
        inviter: $owner,
        teamInvitationCreateData: new TeamInvitationCreateData(
            email: 'invitee@example.com',
            role: TeamRole::Admin,
        ),
    );

    expect($teamInvitation)->toBeInstanceOf(TeamInvitation::class)
        ->and($teamInvitation->team_id)->toBe($team->id)
        ->and($teamInvitation->email)->toBe('invitee@example.com')
        ->and($teamInvitation->role)->toBe(TeamRole::Admin)
        ->and($teamInvitation->invited_by)->toBe((int) $owner->getKey())
        ->and(strlen($teamInvitation->code))->toBe(64)
        ->and($teamInvitation->expires_at?->toDateTimeString())
        ->toBe(now()->addDays((int) config('team.invitation_expiry_days'))->toDateTimeString())
        ->and($teamInvitation->accepted_at)->toBeNull();
});

test('it rejects an email that already belongs to a member regardless of case', function () {
    $owner = makeUser(email: 'owner@example.com');
    app(TeamCreate::class)(
        user: $owner,
        teamCreateData: new TeamCreateData(name: 'Acme'),
    );
    $team = teamOf($owner->refresh());

    expect(fn () => app(TeamInvitationCreate::class)(
        team: $team,
        inviter: $owner,
        teamInvitationCreateData: new TeamInvitationCreateData(
            email: 'OWNER@EXAMPLE.COM',
            role: TeamRole::Member,
        ),
    ))->toThrow(function (TeamMemberAlreadyExistsException $exception): void {
        expect($exception->userMessage())->toBe('This user is already a member of the team.');
    });

    expect(TeamInvitation::query()->where('team_id', $team->id)->count())->toBe(0);
});

test('it rejects an email that already has a pending invitation regardless of case', function () {
    $owner = makeUserWithTeam();
    $team = teamOf($owner);

    app(TeamInvitationCreate::class)(
        team: $team,
        inviter: $owner,
        teamInvitationCreateData: new TeamInvitationCreateData(
            email: 'pending@example.com',
            role: TeamRole::Member,
        ),
    );

    expect(fn () => app(TeamInvitationCreate::class)(
        team: $team,
        inviter: $owner,
        teamInvitationCreateData: new TeamInvitationCreateData(
            email: 'PENDING@EXAMPLE.COM',
            role: TeamRole::Member,
        ),
    ))->toThrow(function (TeamInvitationAlreadySentException $exception): void {
        expect($exception->userMessage())->toBe('An invitation has already been sent to this email address.');
    });

    expect(TeamInvitation::query()->where('team_id', $team->id)->count())->toBe(1);
});

test('an expired invitation does not block a new invitation for the same email', function () {
    $owner = makeUserWithTeam();
    $team = teamOf($owner);
    makeTeamInvitation(
        team: $team,
        inviter: $owner,
        email: 'retry@example.com',
        expiresAt: now()->subDay(),
    );

    $teamInvitation = app(TeamInvitationCreate::class)(
        team: $team,
        inviter: $owner,
        teamInvitationCreateData: new TeamInvitationCreateData(
            email: 'retry@example.com',
            role: TeamRole::Member,
        ),
    );

    expect($teamInvitation->exists)->toBeTrue()
        ->and(TeamInvitation::query()->where('email', 'retry@example.com')->count())->toBe(2);
});
