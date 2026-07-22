<?php

declare(strict_types=1);

namespace Labrodev\Team\Contracts;

/**
 * Implemented by the application's string-backed plan enum. The package owns the
 * plan mechanics (snapshotting, checkout, swaps); the application owns the cases,
 * pricing, and cap keys.
 */
interface PlanContract
{
    public function label(): string;

    public function isPaid(): bool;

    /**
     * The entitlement caps this plan grants, keyed by app-defined cap name.
     * The value -1 means unlimited.
     *
     * @return array<string, mixed>
     */
    public function caps(): array;
}
