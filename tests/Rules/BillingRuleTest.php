<?php

declare(strict_types=1);

use Labrodev\Team\Models\Team;
use Labrodev\Team\Rules\BillingRule;
use Labrodev\Team\Tests\Fixtures\TestPlan;

function teamOnPlan(?TestPlan $testPlan): Team
{
    $team = new Team;
    $team->plan = $testPlan;

    return $team;
}

test('canCheckoutPlan rejects checking out the plan the team is already on', function () {
    expect(BillingRule::canCheckoutPlan(team: teamOnPlan(TestPlan::Pro), plan: TestPlan::Pro))->toBeFalse();
});

test('canCheckoutPlan treats a team without a plan as being on the free plan', function () {
    expect(BillingRule::canCheckoutPlan(team: teamOnPlan(null), plan: TestPlan::Free))->toBeFalse();
});

test('canCheckoutPlan allows switching to a different plan in both directions', function () {
    expect(BillingRule::canCheckoutPlan(team: teamOnPlan(TestPlan::Free), plan: TestPlan::Pro))->toBeTrue()
        ->and(BillingRule::canCheckoutPlan(team: teamOnPlan(TestPlan::Pro), plan: TestPlan::Free))->toBeTrue();
});

test('canCheckoutPlan allows re-selecting the current paid plan while a cancellation is scheduled', function () {
    expect(BillingRule::canCheckoutPlan(
        team: teamOnPlan(TestPlan::Pro),
        plan: TestPlan::Pro,
        cancellationScheduled: true,
    ))->toBeTrue();
});

test('canCheckoutPlan still rejects re-selecting the free plan even during a scheduled cancellation', function () {
    expect(BillingRule::canCheckoutPlan(
        team: teamOnPlan(TestPlan::Free),
        plan: TestPlan::Free,
        cancellationScheduled: true,
    ))->toBeFalse();
});
