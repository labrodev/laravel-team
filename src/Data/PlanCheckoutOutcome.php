<?php

declare(strict_types=1);

namespace Labrodev\Team\Data;

final readonly class PlanCheckoutOutcome
{
    /**
     * @param  array<string, mixed>|null  $checkoutOptions  Provider checkout payload for a new subscription.
     */
    public function __construct(
        public bool $redirectsExternally,
        public ?string $redirectUrl = null,
        public ?string $routeName = null,
        public ?string $toastType = null,
        public ?string $toastMessage = null,
        public ?array $checkoutOptions = null,
    ) {}
}
