<?php

declare(strict_types=1);

namespace Labrodev\Team\Services;

use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\Log;
use Labrodev\Team\Actions\TeamPlanUpdate;
use Labrodev\Team\Contracts\BillingClient;
use Labrodev\Team\Contracts\PlanContract;
use Labrodev\Team\Data\PlanCheckoutOutcome;
use Labrodev\Team\Exceptions\PlanChangeNotAllowedException;
use Labrodev\Team\Models\Team;
use Labrodev\Team\Rules\BillingRule;
use Labrodev\Team\Support\ConfiguredPlan;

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
        if (! BillingRule::canCheckoutPlan(team: $team, plan: $plan)) {
            throw PlanChangeNotAllowedException::make();
        }

        if (config('team.sandbox') === true) {
            return $this->applyWithoutPayment(team: $team, plan: $plan);
        }

        if ($plan === ConfiguredPlan::free()) {
            return $this->cancelToFree($team);
        }

        if ($this->billingClient->hasActiveSubscription($team)) {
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

    private function cancelToFree(Team $team): PlanCheckoutOutcome
    {
        if ($this->billingClient->hasActiveSubscription($team)) {
            $this->billingClient->cancelSubscription($team);
        }

        ($this->teamPlanUpdate)(team: $team, plan: ConfiguredPlan::free());

        return $this->success('Your subscription has been cancelled.');
    }

    private function swapPlan(Team $team, PlanContract $plan): PlanCheckoutOutcome
    {
        $this->billingClient->swapPlan(team: $team, plan: $plan);

        ($this->teamPlanUpdate)(team: $team, plan: $plan);

        return $this->success('Your plan has been updated.');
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
