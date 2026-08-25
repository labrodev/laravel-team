<?php

declare(strict_types=1);

namespace Labrodev\Team\Data;

use Labrodev\Team\Enums\PendingBillingChange;

final readonly class PlanCheckoutOutcome
{
    /**
     * @param  array<string, mixed>|null  $checkoutOptions  Provider checkout payload for a new subscription.
     * @param  PendingBillingChange|null  $pendingChange  Accepted by the provider; the effect lands via webhook.
     * @param  string|null  $targetPlanValue  Plan enum backing value the client polls for on a PlanChange.
     */
    public function __construct(
        public bool $redirectsExternally,
        public ?string $redirectUrl = null,
        public ?string $routeName = null,
        public ?string $toastType = null,
        public ?string $toastMessage = null,
        public ?array $checkoutOptions = null,
        public ?PendingBillingChange $pendingChange = null,
        public ?string $targetPlanValue = null,
    ) {}
}
