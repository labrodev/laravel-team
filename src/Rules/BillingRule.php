<?php

declare(strict_types=1);

namespace Labrodev\Team\Rules;

use Labrodev\Team\Contracts\PlanContract;
use Labrodev\Team\Models\Team;
use Labrodev\Team\Support\ConfiguredPlan;

final readonly class BillingRule
{
    public static function canCheckoutPlan(Team $team, PlanContract $plan): bool
    {
        $currentPlan = $team->plan ?? ConfiguredPlan::free();

        // Checking out the plan the team is already on is never allowed;
        // provider-specific preconditions (e.g. a configured price id) belong
        // to the billing adapter, not to this package.
        return $plan !== $currentPlan;
    }
}
