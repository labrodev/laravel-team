<?php

declare(strict_types=1);

namespace Labrodev\Team\Contracts;

use Labrodev\Team\Data\TeamSubscriptionState;
use Labrodev\Team\Models\Team;

/**
 * The billing-gateway seam. Adapter packages (e.g. labrodev/laravel-team-paddle)
 * implement this against a concrete payment provider.
 */
interface BillingClient
{
    /**
     * @return array<string, mixed> provider checkout payload for the frontend
     */
    public function createSubscriptionCheckout(
        Team $team,
        PlanContract $plan,
        string $customerEmail,
        string $customerName,
        string $returnUrl,
    ): array;

    public function swapPlan(Team $team, PlanContract $plan): void;

    public function cancelSubscription(Team $team): void;

    /**
     * Clear a scheduled cancellation so the subscription keeps renewing.
     */
    public function resumeSubscription(Team $team): void;

    public function hasActiveSubscription(Team $team): bool;

    public function subscriptionState(Team $team): TeamSubscriptionState;
}
