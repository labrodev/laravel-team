<?php

declare(strict_types=1);

namespace Labrodev\Team\Enums;

/**
 * A billing operation was accepted by the provider but its effect lands
 * asynchronously (webhook). Tells the frontend which page state to poll for:
 * PlanChange flips the team's plan, Cancellation makes the grace state appear
 * (plan unchanged), Resumption makes the grace state disappear.
 */
enum PendingBillingChange: string
{
    case PlanChange = 'plan_change';
    case Cancellation = 'cancellation';
    case Resumption = 'resumption';
}
