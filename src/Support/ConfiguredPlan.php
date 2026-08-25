<?php

declare(strict_types=1);

namespace Labrodev\Team\Support;

use BackedEnum;
use Labrodev\Team\Contracts\PlanContract;

/**
 * Resolves the application's plan enum from the `team` config. The package owns
 * the plan mechanics; the application supplies the enum (`team.plan_enum`) and
 * the case newly created teams start on (`team.free_plan`).
 */
final readonly class ConfiguredPlan
{
    /**
     * @return class-string<BackedEnum&PlanContract>
     */
    public static function enumClass(): string
    {
        /** @var class-string<BackedEnum&PlanContract> $planEnum */
        $planEnum = config('team.plan_enum');

        return $planEnum;
    }

    public static function free(): PlanContract
    {
        return self::fromValue((string) config('team.free_plan'));
    }

    public static function fromValue(string $value): PlanContract
    {
        $planEnum = self::enumClass();

        return $planEnum::from($value);
    }

    /**
     * The enum backing value of a plan. Plans are string-backed enums by
     * package convention (see enumClass()).
     */
    public static function valueOf(PlanContract $plan): string
    {
        if (! $plan instanceof BackedEnum) {
            return '';
        }

        return (string) $plan->value;
    }
}
