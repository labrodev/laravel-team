<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Event;
use Illuminate\Validation\ValidationException;
use Labrodev\Team\Actions\TeamCreate;
use Labrodev\Team\Data\TeamCreateData;
use Labrodev\Team\Enums\TeamRole;
use Labrodev\Team\Events\TeamRegistered;
use Labrodev\Team\Exceptions\UserAlreadyInTeamException;
use Labrodev\Team\Models\SubscriptionPlan;
use Labrodev\Team\Models\Team;
use Labrodev\Team\Tests\Fixtures\TestPlan;

test('it creates a team with a plan snapshot and binds the user as owner', function () {
    $user = makeUser();

    $team = app(TeamCreate::class)(
        user: $user,
        teamCreateData: new TeamCreateData(name: 'Acme Watchdogs'),
    );

    $subscriptionPlan = SubscriptionPlan::query()->where('team_id', $team->id)->first();

    expect($team)->toBeInstanceOf(Team::class)
        ->and($team->name)->toBe('Acme Watchdogs')
        ->and($team->uuid)->toBeString()->not->toBe('')
        ->and($team->plan)->toBe(TestPlan::Free)
        ->and($user->refresh()->team_id)->toBe($team->id)
        ->and($user->teamRole())->toBe(TeamRole::Owner)
        ->and($subscriptionPlan)->not->toBeNull()
        ->and($subscriptionPlan?->plan)->toBe(TestPlan::Free)
        ->and($subscriptionPlan?->caps)->toBe(TestPlan::Free->caps());
});

test('it dispatches the TeamRegistered event', function () {
    Event::fake([TeamRegistered::class]);

    $user = makeUser();

    $team = app(TeamCreate::class)(
        user: $user,
        teamCreateData: new TeamCreateData(name: 'Acme Watchdogs'),
    );

    Event::assertDispatched(
        TeamRegistered::class,
        fn (TeamRegistered $teamRegistered): bool => $teamRegistered->team->is($team),
    );
});

test('a user who already has a team cannot create another', function () {
    $user = makeUserWithTeam();

    expect(fn () => app(TeamCreate::class)(
        user: $user,
        teamCreateData: new TeamCreateData(name: 'Second Team'),
    ))->toThrow(UserAlreadyInTeamException::class);
});

test('equal team names are allowed across users (teams have no slug identity)', function () {
    $first = makeUser(email: 'first@example.com');
    $second = makeUser(email: 'second@example.com');

    $firstTeam = app(TeamCreate::class)(
        user: $first,
        teamCreateData: new TeamCreateData(name: 'Duplicate Name'),
    );
    $secondTeam = app(TeamCreate::class)(
        user: $second,
        teamCreateData: new TeamCreateData(name: 'Duplicate Name'),
    );

    expect($firstTeam->name)->toBe('Duplicate Name')
        ->and($secondTeam->name)->toBe('Duplicate Name')
        ->and($firstTeam->uuid)->not->toBe($secondTeam->uuid);
});

test('validation rejects a missing name', function () {
    expect(fn () => TeamCreateData::validateAndCreate([]))
        ->toThrow(ValidationException::class);
});
