<?php

declare(strict_types=1);

namespace Labrodev\Team\Actions;

use Illuminate\Support\Facades\DB;
use Labrodev\Team\Contracts\PlanContract;
use Labrodev\Team\Models\Team;

final readonly class TeamPlanUpdate
{
    public function __construct(
        private SubscriptionPlanUpdate $subscriptionPlanUpdate,
    ) {}

    public function __invoke(Team $team, PlanContract $plan): Team
    {
        DB::transaction(function () use ($team, $plan): void {
            $team->plan = $plan;
            $team->save();

            $subscriptionPlan = $team->subscriptionPlan;

            if ($subscriptionPlan !== null) {
                ($this->subscriptionPlanUpdate)(subscriptionPlan: $subscriptionPlan, plan: $plan);
            }
        });

        return $team->refresh();
    }
}
