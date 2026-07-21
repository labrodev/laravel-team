<?php

declare(strict_types=1);

namespace Labrodev\Team\Data\Casters;

use Labrodev\Team\Contracts\PlanContract;
use Labrodev\Team\Support\ConfiguredPlan;
use Spatie\LaravelData\Casts\Cast;
use Spatie\LaravelData\Data;
use Spatie\LaravelData\Support\Creation\CreationContext;
use Spatie\LaravelData\Support\DataProperty;

/**
 * Casts a payload plan value into a case of the application's configured plan
 * enum (config `team.plan_enum`).
 */
final class PlanCaster implements Cast
{
    /**
     * @param  array<string, mixed>  $properties
     * @param  CreationContext<Data>  $context
     */
    public function cast(DataProperty $property, mixed $value, array $properties, CreationContext $context): PlanContract
    {
        if ($value instanceof PlanContract) {
            return $value;
        }

        return ConfiguredPlan::fromValue((string) $value);
    }
}
