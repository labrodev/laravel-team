<?php

declare(strict_types=1);

use Carbon\CarbonImmutable;
use Labrodev\Team\Contracts\BillingClient;
use Labrodev\Team\Contracts\PlanContract;
use Labrodev\Team\Data\PlanCheckoutOutcome;
use Labrodev\Team\Data\TeamSubscriptionState;
use Labrodev\Team\Enums\PendingBillingChange;
use Labrodev\Team\Exceptions\PlanChangeNotAllowedException;
use Labrodev\Team\Models\Team;
use Labrodev\Team\Services\StartPlanCheckout;
use Labrodev\Team\Tests\Fixtures\TestPlan;

/**
 * Records calls instead of contacting a payment provider; a contract fake for
 * the Labrodev\Team\Contracts\BillingClient seam.
 */
function fakeBillingClient(
    bool $hasActiveSubscription = false,
    bool $cancellationScheduled = false,
): BillingClient {
    $subscriptionState = new TeamSubscriptionState(
        active: $hasActiveSubscription,
        cancellationScheduled: $cancellationScheduled,
        endsAt: $cancellationScheduled ? CarbonImmutable::now()->addDays(10) : null,
        status: $hasActiveSubscription ? 'active' : null,
    );

    return new class($subscriptionState) implements BillingClient
    {
        /** @var list<array<int, string>> */
        public array $calls = [];

        public function __construct(private readonly TeamSubscriptionState $subscriptionState) {}

        public function createSubscriptionCheckout(
            Team $team,
            PlanContract $plan,
            string $customerEmail,
            string $customerName,
            string $returnUrl,
        ): array {
            $this->calls[] = ['createSubscriptionCheckout', $plan->label()];

            return [
                'items' => [['priceId' => 'pri_fake', 'quantity' => 1]],
                'customer' => ['email' => $customerEmail, 'name' => $customerName],
                'settings' => ['successUrl' => $returnUrl],
            ];
        }

        public function swapPlan(Team $team, PlanContract $plan): void
        {
            $this->calls[] = ['swapPlan', $plan->label()];
        }

        public function cancelSubscription(Team $team): void
        {
            $this->calls[] = ['cancelSubscription'];
        }

        public function resumeSubscription(Team $team): void
        {
            $this->calls[] = ['resumeSubscription'];
        }

        public function hasActiveSubscription(Team $team): bool
        {
            return $this->subscriptionState->active;
        }

        public function subscriptionState(Team $team): TeamSubscriptionState
        {
            return $this->subscriptionState;
        }
    };
}

test('sandbox mode applies the plan directly without touching the billing provider', function () {
    config()->set('team.sandbox', true);

    $billingClient = fakeBillingClient();
    $this->instance(BillingClient::class, $billingClient);

    $user = makeUserWithTeam();
    $team = teamOf($user);

    $outcome = app(StartPlanCheckout::class)(
        team: $team,
        plan: TestPlan::Pro,
        customerName: $user->name,
        customerEmail: $user->email,
        returnUrl: 'https://example.test/return',
    );

    expect($outcome)->toBeInstanceOf(PlanCheckoutOutcome::class)
        ->and($outcome->redirectsExternally)->toBeFalse()
        ->and($outcome->routeName)->toBe('account.plan')
        ->and($outcome->toastType)->toBe('success')
        ->and($outcome->toastMessage)->toContain('sandbox')
        ->and($outcome->checkoutOptions)->toBeNull()
        ->and($billingClient->calls)->toBe([])
        ->and($team->refresh()->plan)->toBe(TestPlan::Pro)
        ->and($team->subscriptionPlan?->plan)->toBe(TestPlan::Pro)
        ->and($team->subscriptionPlan?->cap('widgets'))->toBe(-1);
});

test('checkout to the current plan is rejected', function () {
    config()->set('team.sandbox', true);
    $this->instance(BillingClient::class, fakeBillingClient());

    $user = makeUserWithTeam();
    $team = teamOf($user);

    expect(fn () => app(StartPlanCheckout::class)(
        team: $team,
        plan: TestPlan::Free,
        customerName: $user->name,
        customerEmail: $user->email,
        returnUrl: 'https://example.test/return',
    ))->toThrow(PlanChangeNotAllowedException::class);
});

test('a new subscription returns provider checkout options and leaves the plan unchanged', function () {
    config()->set('team.sandbox', false);

    $billingClient = fakeBillingClient(hasActiveSubscription: false);
    $this->instance(BillingClient::class, $billingClient);

    $user = makeUserWithTeam();
    $team = teamOf($user);

    $outcome = app(StartPlanCheckout::class)(
        team: $team,
        plan: TestPlan::Pro,
        customerName: 'Jane Doe',
        customerEmail: 'jane@example.com',
        returnUrl: 'https://example.test/return',
    );

    expect($outcome->redirectsExternally)->toBeFalse()
        ->and($outcome->routeName)->toBeNull()
        ->and($outcome->toastMessage)->toBeNull()
        ->and($outcome->checkoutOptions)->toBe([
            'items' => [['priceId' => 'pri_fake', 'quantity' => 1]],
            'customer' => ['email' => 'jane@example.com', 'name' => 'Jane Doe'],
            'settings' => ['successUrl' => 'https://example.test/return'],
        ])
        ->and($billingClient->calls)->toBe([['createSubscriptionCheckout', 'Pro']])
        ->and($team->refresh()->plan)->toBe(TestPlan::Free);
});

test('a team with an active subscription gets a pending swap and keeps its plan until the webhook', function () {
    config()->set('team.sandbox', false);

    $billingClient = fakeBillingClient(hasActiveSubscription: true);
    $this->instance(BillingClient::class, $billingClient);

    $user = makeUserWithTeam();
    $team = teamOf($user);

    $outcome = app(StartPlanCheckout::class)(
        team: $team,
        plan: TestPlan::Pro,
        customerName: $user->name,
        customerEmail: $user->email,
        returnUrl: 'https://example.test/return',
    );

    expect($outcome->toastMessage)->toBeNull()
        ->and($outcome->pendingChange)->toBe(PendingBillingChange::PlanChange)
        ->and($outcome->targetPlanValue)->toBe('pro')
        ->and($billingClient->calls)->toBe([['swapPlan', 'Pro']])
        ->and($team->refresh()->plan)->toBe(TestPlan::Free);
});

test('downgrading to free cancels the subscription but keeps the paid plan until the webhook', function () {
    config()->set('team.sandbox', false);

    $billingClient = fakeBillingClient(hasActiveSubscription: true);
    $this->instance(BillingClient::class, $billingClient);

    $user = makeUserWithTeam();
    $team = teamOf($user);
    $team->plan = TestPlan::Pro;
    $team->save();

    $outcome = app(StartPlanCheckout::class)(
        team: $team,
        plan: TestPlan::Free,
        customerName: $user->name,
        customerEmail: $user->email,
        returnUrl: 'https://example.test/return',
    );

    expect($outcome->toastMessage)->toBeNull()
        ->and($outcome->pendingChange)->toBe(PendingBillingChange::Cancellation)
        ->and($billingClient->calls)->toBe([['cancelSubscription']])
        ->and($team->refresh()->plan)->toBe(TestPlan::Pro);
});

test('downgrading to free while a cancellation is already scheduled is an idempotent no-op', function () {
    config()->set('team.sandbox', false);

    $billingClient = fakeBillingClient(hasActiveSubscription: true, cancellationScheduled: true);
    $this->instance(BillingClient::class, $billingClient);

    $user = makeUserWithTeam();
    $team = teamOf($user);
    $team->plan = TestPlan::Pro;
    $team->save();

    $outcome = app(StartPlanCheckout::class)(
        team: $team,
        plan: TestPlan::Free,
        customerName: $user->name,
        customerEmail: $user->email,
        returnUrl: 'https://example.test/return',
    );

    expect($outcome->toastType)->toBe('info')
        ->and($outcome->pendingChange)->toBeNull()
        ->and($billingClient->calls)->toBe([])
        ->and($team->refresh()->plan)->toBe(TestPlan::Pro);
});

test('re-selecting the current paid plan during a scheduled cancellation resumes the subscription', function () {
    config()->set('team.sandbox', false);

    $billingClient = fakeBillingClient(hasActiveSubscription: true, cancellationScheduled: true);
    $this->instance(BillingClient::class, $billingClient);

    $user = makeUserWithTeam();
    $team = teamOf($user);
    $team->plan = TestPlan::Pro;
    $team->save();

    $outcome = app(StartPlanCheckout::class)(
        team: $team,
        plan: TestPlan::Pro,
        customerName: $user->name,
        customerEmail: $user->email,
        returnUrl: 'https://example.test/return',
    );

    expect($outcome->pendingChange)->toBe(PendingBillingChange::Resumption)
        ->and($billingClient->calls)->toBe([['resumeSubscription']])
        ->and($team->refresh()->plan)->toBe(TestPlan::Pro);
});

test('choosing another paid plan during a scheduled cancellation resumes and then swaps', function () {
    config()->set('team.sandbox', false);

    $billingClient = fakeBillingClient(hasActiveSubscription: true, cancellationScheduled: true);
    $this->instance(BillingClient::class, $billingClient);

    $user = makeUserWithTeam();
    $team = teamOf($user);

    $outcome = app(StartPlanCheckout::class)(
        team: $team,
        plan: TestPlan::Pro,
        customerName: $user->name,
        customerEmail: $user->email,
        returnUrl: 'https://example.test/return',
    );

    expect($outcome->pendingChange)->toBe(PendingBillingChange::PlanChange)
        ->and($outcome->targetPlanValue)->toBe('pro')
        ->and($billingClient->calls)->toBe([['resumeSubscription'], ['swapPlan', 'Pro']])
        ->and($team->refresh()->plan)->toBe(TestPlan::Free);
});

test('downgrading to free without an active subscription skips the provider cancellation', function () {
    config()->set('team.sandbox', false);

    $billingClient = fakeBillingClient(hasActiveSubscription: false);
    $this->instance(BillingClient::class, $billingClient);

    $user = makeUserWithTeam();
    $team = teamOf($user);
    $team->plan = TestPlan::Pro;
    $team->save();

    app(StartPlanCheckout::class)(
        team: $team,
        plan: TestPlan::Free,
        customerName: $user->name,
        customerEmail: $user->email,
        returnUrl: 'https://example.test/return',
    );

    expect($billingClient->calls)->toBe([])
        ->and($team->refresh()->plan)->toBe(TestPlan::Free);
});
