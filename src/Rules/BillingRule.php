<?php

declare(strict_types=1);

namespace Labrodev\Team\Rules;

use Labrodev\Team\Contracts\PlanContract;
use Labrodev\Team\Models\Team;
use Labrodev\Team\Support\ConfiguredPlan;

final readonly class BillingRule
{
    public static function canCheckoutPlan(
        Team $team,
        PlanContract $plan,
        bool $cancellationScheduled = false,
    ): bool {
        $currentPlan = $team->plan ?? ConfiguredPlan::free();

        // Checking out the current plan is a no-op — except re-selecting the
        // current PAID plan while a cancellation is scheduled, which means
        // "resume". Provider-specific preconditions (e.g. a configured price
        // id) belong to the billing adapter, not to this package.
        if ($plan === $currentPlan) {
            return $cancellationScheduled && $plan !== ConfiguredPlan::free();
        }

        return true;
    }
}
