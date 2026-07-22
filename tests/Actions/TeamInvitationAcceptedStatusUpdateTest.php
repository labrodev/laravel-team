<?php

declare(strict_types=1);

use Labrodev\Team\Actions\TeamInvitationAcceptedStatusUpdate;
use Labrodev\Team\Enums\TeamRole;
use Labrodev\Team\Exceptions\TeamInvitationAlreadyAcceptedException;
use Labrodev\Team\Exceptions\TeamInvitationEmailMismatchException;
use Labrodev\Team\Exceptions\TeamInvitationExpiredException;
use Labrodev\Team\Queries\MembershipQuery;

test('it accepts a pending invitation, creates the membership and switches the user', function () {
    $owner = makeUserWithTeam();
    $team = teamOf($owner);
    $invitee = makeUser(name: 'Invitee', email: 'invitee@example.com');
    $teamInvitation = makeTeamInvitation(
        team: $team,
        inviter: $owner,
        email: 'invitee@example.com',
        teamRole: TeamRole::Admin,
        expiresAt: now()->addDays(3),
    );

    app(TeamInvitationAcceptedStatusUpdate::class)(teamInvitation: $teamInvitation, user: $invitee);

    expect($invitee->teamRole($team))->toBe(TeamRole::Admin)
        ->and($teamInvitation->refresh()->accepted_at)->not->toBeNull()
        ->and($invitee->refresh()->current_team_id)->toBe($team->id);
});

test('it matches the invitation email case-insensitively', function () {
    $owner = makeUserWithTeam();
    $team = teamOf($owner);
    $invitee = makeUser(name: 'Invitee', email: 'mixed.case@example.com');
    $teamInvitation = makeTeamInvitation(
        team: $team,
        inviter: $owner,
        email: 'Mixed.Case@EXAMPLE.com',
        teamRole: TeamRole::Member,
    );

    app(TeamInvitationAcceptedStatusUpdate::class)(teamInvitation: $teamInvitation, user: $invitee);

    expect($invitee->teamRole($team))->toBe(TeamRole::Member)
        ->and($teamInvitation->refresh()->accepted_at)->not->toBeNull();
});

test('accepting is idempotent when the user is already a member', function () {
    $owner = makeUserWithTeam();
    $team = teamOf($owner);
    $invitee = makeUser(name: 'Invitee', email: 'already.member@example.com');
    addTeamMember($team, $invitee, TeamRole::Member);
    $teamInvitation = makeTeamInvitation(
        team: $team,
        inviter: $owner,
        email: 'already.member@example.com',
        teamRole: TeamRole::Admin,
    );

    app(TeamInvitationAcceptedStatusUpdate::class)(teamInvitation: $teamInvitation, user: $invitee);

    expect(app(MembershipQuery::class)->forTeamAndUser($team->id, (int) $invitee->getKey())->count())->toBe(1)
        ->and($invitee->teamRole($team))->toBe(TeamRole::Member)
        ->and($teamInvitation->refresh()->accepted_at)->not->toBeNull()
        ->and($invitee->refresh()->current_team_id)->toBe($team->id);
})->note('The existing membership (and its role) is kept; only accepted_at and the current team change.');

test('it rejects an invitation that was already accepted', function () {
    $owner = makeUserWithTeam();
    $team = teamOf($owner);
    $invitee = makeUser(name: 'Invitee', email: 'twice@example.com');
    $teamInvitation = makeTeamInvitation(
        team: $team,
        inviter: $owner,
        email: 'twice@example.com',
        acceptedAt: now()->subHour(),
    );

    expect(fn () => app(TeamInvitationAcceptedStatusUpdate::class)(teamInvitation: $teamInvitation, user: $invitee))
        ->toThrow(function (TeamInvitationAlreadyAcceptedException $exception): void {
            expect($exception->userMessage())->toBe('This invitation has already been accepted.');
        });

    expect(app(MembershipQuery::class)->forTeamAndUser($team->id, (int) $invitee->getKey())->exists())->toBeFalse();
});

test('it rejects an expired invitation', function () {
    $owner = makeUserWithTeam();
    $team = teamOf($owner);
    $invitee = makeUser(name: 'Invitee', email: 'late@example.com');
    $teamInvitation = makeTeamInvitation(
        team: $team,
        inviter: $owner,
        email: 'late@example.com',
        expiresAt: now()->subDay(),
    );

    expect(fn () => app(TeamInvitationAcceptedStatusUpdate::class)(teamInvitation: $teamInvitation, user: $invitee))
        ->toThrow(function (TeamInvitationExpiredException $exception): void {
            expect($exception->userMessage())->toBe('This invitation has expired.');
        });

    expect(app(MembershipQuery::class)->forTeamAndUser($team->id, (int) $invitee->getKey())->exists())->toBeFalse()
        ->and($teamInvitation->refresh()->accepted_at)->toBeNull();
});

test('it rejects an invitation that belongs to a different email address', function () {
    $owner = makeUserWithTeam();
    $team = teamOf($owner);
    $wrongUser = makeUser(name: 'Stranger', email: 'someone.else@example.com');
    $teamInvitation = makeTeamInvitation(
        team: $team,
        inviter: $owner,
        email: 'intended@example.com',
    );

    expect(fn () => app(TeamInvitationAcceptedStatusUpdate::class)(teamInvitation: $teamInvitation, user: $wrongUser))
        ->toThrow(function (TeamInvitationEmailMismatchException $exception): void {
            expect($exception->userMessage())->toBe('This invitation was sent to a different email address.');
        });

    expect(app(MembershipQuery::class)->forTeamAndUser($team->id, (int) $wrongUser->getKey())->exists())->toBeFalse()
        ->and($teamInvitation->refresh()->accepted_at)->toBeNull();
});
