<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Event;
use Illuminate\Validation\ValidationException;
use Labrodev\Team\Actions\TeamCreate;
use Labrodev\Team\Data\TeamCreateData;
use Labrodev\Team\Enums\TeamRole;
use Labrodev\Team\Events\TeamRegistered;
use Labrodev\Team\Models\SubscriptionPlan;
use Labrodev\Team\Models\Team;
use Labrodev\Team\Tests\Fixtures\TestPlan;

test('it creates a team with owner membership, plan snapshot and switches the user to it', function () {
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
        ->and($user->refresh()->current_team_id)->toBe($team->id)
        ->and($user->teamRole($team))->toBe(TeamRole::Owner)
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

test('equal team names are allowed (teams have no slug identity)', function () {
    $user = makeUser();

    $first = app(TeamCreate::class)(
        user: $user,
        teamCreateData: new TeamCreateData(name: 'Duplicate Name'),
    );

    $second = app(TeamCreate::class)(
        user: $user,
        teamCreateData: new TeamCreateData(name: 'Duplicate Name'),
    );

    expect($first->name)->toBe('Duplicate Name')
        ->and($second->name)->toBe('Duplicate Name')
        ->and($first->uuid)->not->toBe($second->uuid);
});

test('validation rejects a missing name', function () {
    expect(fn () => TeamCreateData::validateAndCreate([]))
        ->toThrow(ValidationException::class);
});
