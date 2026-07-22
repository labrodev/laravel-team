<?php

declare(strict_types=1);

namespace Labrodev\Team\Actions;

use Labrodev\Team\Contracts\PlanContract;
use Labrodev\Team\Models\SubscriptionPlan;

final readonly class SubscriptionPlanUpdate
{
    public function __invoke(SubscriptionPlan $subscriptionPlan, PlanContract $plan): SubscriptionPlan
    {
        $subscriptionPlan->plan = $plan;
        $subscriptionPlan->caps = $plan->caps();
        $subscriptionPlan->save();

        return $subscriptionPlan;
    }
}
