<?php

declare(strict_types=1);

use Labrodev\Team\Actions\TeamInvitationAcceptedStatusUpdate;
use Labrodev\Team\Enums\TeamRole;
use Labrodev\Team\Exceptions\TeamInvitationAlreadyAcceptedException;
use Labrodev\Team\Exceptions\TeamInvitationEmailMismatchException;
use Labrodev\Team\Exceptions\TeamInvitationExpiredException;
use Labrodev\Team\Exceptions\UserAlreadyInTeamException;

test('it accepts a pending invitation and binds the team-less user to the team', function () {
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

    expect($invitee->refresh()->team_id)->toBe($team->id)
        ->and($invitee->teamRole())->toBe(TeamRole::Admin)
        ->and($teamInvitation->refresh()->accepted_at)->not->toBeNull();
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

    expect($invitee->refresh()->team_id)->toBe($team->id)
        ->and($invitee->teamRole())->toBe(TeamRole::Member)
        ->and($teamInvitation->refresh()->accepted_at)->not->toBeNull();
});

test('a user who already belongs to a team cannot accept an invitation', function () {
    $owner = makeUserWithTeam();
    $team = teamOf($owner);
    // The invitee already owns their own team.
    $invitee = makeUserWithTeam('Invitee Home');
    $invitee->email = 'already.teamed@example.com';
    $invitee->save();
    $teamInvitation = makeTeamInvitation(
        team: $team,
        inviter: $owner,
        email: 'already.teamed@example.com',
        teamRole: TeamRole::Admin,
    );

    expect(fn () => app(TeamInvitationAcceptedStatusUpdate::class)(teamInvitation: $teamInvitation, user: $invitee))
        ->toThrow(UserAlreadyInTeamException::class);

    expect($teamInvitation->refresh()->accepted_at)->toBeNull();
});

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

    expect($invitee->refresh()->team_id)->toBeNull();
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

    expect($invitee->refresh()->team_id)->toBeNull()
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

    expect($wrongUser->refresh()->team_id)->toBeNull()
        ->and($teamInvitation->refresh()->accepted_at)->toBeNull();
});
