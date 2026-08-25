<?php

declare(strict_types=1);

namespace Labrodev\Team\Services;

use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\Log;
use Labrodev\Team\Actions\TeamPlanUpdate;
use Labrodev\Team\Contracts\BillingClient;
use Labrodev\Team\Contracts\PlanContract;
use Labrodev\Team\Data\PlanCheckoutOutcome;
use Labrodev\Team\Data\TeamSubscriptionState;
use Labrodev\Team\Enums\PendingBillingChange;
use Labrodev\Team\Exceptions\PlanChangeNotAllowedException;
use Labrodev\Team\Models\Team;
use Labrodev\Team\Rules\BillingRule;
use Labrodev\Team\Support\ConfiguredPlan;

/**
 * The provider webhook is the single writer of the team's plan: swap and
 * cancel branches only instruct the provider and report a PendingBillingChange
 * for the frontend to poll on. TeamPlanUpdate runs directly only where no
 * webhook will ever arrive (sandbox, no provider subscription).
 */
final readonly class StartPlanCheckout
{
    public function __construct(
        private BillingClient $billingClient,
        private TeamPlanUpdate $teamPlanUpdate,
    ) {}

    public function __invoke(
        Team $team,
        PlanContract $plan,
        string $customerName,
        string $customerEmail,
        string $returnUrl,
    ): PlanCheckoutOutcome {
        $subscriptionState = $this->billingClient->subscriptionState($team);

        if (! BillingRule::canCheckoutPlan(
            team: $team,
            plan: $plan,
            cancellationScheduled: $subscriptionState->cancellationScheduled,
        )) {
            throw PlanChangeNotAllowedException::make();
        }

        if (config('team.sandbox') === true) {
            return $this->applyWithoutPayment(team: $team, plan: $plan);
        }

        if ($plan === ConfiguredPlan::free()) {
            return $this->cancelToFree(team: $team, subscriptionState: $subscriptionState);
        }

        if ($subscriptionState->cancellationScheduled) {
            return $this->resumeAndMaybeSwap(team: $team, plan: $plan);
        }

        if ($subscriptionState->active) {
            return $this->swapPlan(team: $team, plan: $plan);
        }

        return $this->startNewSubscription(
            team: $team,
            plan: $plan,
            customerName: $customerName,
            customerEmail: $customerEmail,
            returnUrl: $returnUrl,
        );
    }

    /**
     * Sandbox path: apply the plan immediately with no payment provider involved.
     */
    private function applyWithoutPayment(Team $team, PlanContract $plan): PlanCheckoutOutcome
    {
        if (App::isProduction()) {
            Log::warning('Team sandbox mode applied a plan change in production without payment.', [
                'team_id' => $team->id,
                'plan' => $plan->label(),
            ]);
        }

        ($this->teamPlanUpdate)(team: $team, plan: $plan);

        return $this->success('Your plan has been updated (sandbox mode — no payment was taken).');
    }

    private function cancelToFree(Team $team, TeamSubscriptionState $subscriptionState): PlanCheckoutOutcome
    {
        if ($subscriptionState->cancellationScheduled) {
            // Idempotent: a second cancel while one is already scheduled would
            // be rejected by the provider anyway.
            return new PlanCheckoutOutcome(
                redirectsExternally: false,
                toastType: 'info',
                toastMessage: 'Your subscription is already scheduled to cancel.',
            );
        }

        if (! $subscriptionState->active) {
            // No provider subscription exists (drift, sandbox history) — no
            // webhook will ever arrive, so this is the one non-sandbox path
            // that applies the plan directly.
            ($this->teamPlanUpdate)(team: $team, plan: ConfiguredPlan::free());

            return $this->success('Your subscription has been cancelled.');
        }

        $this->billingClient->cancelSubscription($team);

        return new PlanCheckoutOutcome(
            redirectsExternally: false,
            pendingChange: PendingBillingChange::Cancellation,
        );
    }

    /**
     * A paid plan chosen while a cancellation is scheduled: clear the scheduled
     * cancellation, then swap when the target differs from the current plan.
     */
    private function resumeAndMaybeSwap(Team $team, PlanContract $plan): PlanCheckoutOutcome
    {
        $this->billingClient->resumeSubscription($team);

        $currentPlan = $team->plan ?? ConfiguredPlan::free();

        if ($plan === $currentPlan) {
            return new PlanCheckoutOutcome(
                redirectsExternally: false,
                pendingChange: PendingBillingChange::Resumption,
            );
        }

        $this->billingClient->swapPlan(team: $team, plan: $plan);

        return new PlanCheckoutOutcome(
            redirectsExternally: false,
            pendingChange: PendingBillingChange::PlanChange,
            targetPlanValue: ConfiguredPlan::valueOf($plan),
        );
    }

    private function swapPlan(Team $team, PlanContract $plan): PlanCheckoutOutcome
    {
        $this->billingClient->swapPlan(team: $team, plan: $plan);

        return new PlanCheckoutOutcome(
            redirectsExternally: false,
            pendingChange: PendingBillingChange::PlanChange,
            targetPlanValue: ConfiguredPlan::valueOf($plan),
        );
    }

    private function startNewSubscription(
        Team $team,
        PlanContract $plan,
        string $customerName,
        string $customerEmail,
        string $returnUrl,
    ): PlanCheckoutOutcome {
        $options = $this->billingClient->createSubscriptionCheckout(
            team: $team,
            plan: $plan,
            customerEmail: $customerEmail,
            customerName: $customerName,
            returnUrl: $returnUrl,
        );

        return new PlanCheckoutOutcome(
            redirectsExternally: false,
            checkoutOptions: $options,
        );
    }

    private function success(string $message): PlanCheckoutOutcome
    {
        return new PlanCheckoutOutcome(
            redirectsExternally: false,
            routeName: (string) config('team.plan_route', 'account.plan'),
            toastType: 'success',
            toastMessage: $message,
        );
    }
}
