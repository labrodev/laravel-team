<?php

declare(strict_types=1);

namespace Labrodev\Team\Data;

use Carbon\CarbonImmutable;

/**
 * Provider-neutral snapshot of a team's subscription, produced by the billing
 * adapter. `active` means the provider considers the subscription usable;
 * `cancellationScheduled` means it is active but will end at `endsAt` (the
 * cancel-grace period). `status` is the raw provider status, display-only.
 */
final readonly class TeamSubscriptionState
{
    public function __construct(
        public bool $active,
        public bool $cancellationScheduled,
        public ?CarbonImmutable $endsAt = null,
        public ?string $status = null,
    ) {}

    public static function none(): self
    {
        return new self(active: false, cancellationScheduled: false);
    }
}
