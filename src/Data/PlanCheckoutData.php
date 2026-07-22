<?php

declare(strict_types=1);

namespace Labrodev\Team\Data;

use Illuminate\Validation\Rule;
use Labrodev\Team\Contracts\PlanContract;
use Labrodev\Team\Data\Casters\PlanCaster;
use Labrodev\Team\Support\ConfiguredPlan;
use Spatie\LaravelData\Attributes\WithCast;
use Spatie\LaravelData\Data;

final class PlanCheckoutData extends Data
{
    public function __construct(
        #[WithCast(PlanCaster::class)]
        public PlanContract $plan,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public static function rules(): array
    {
        return [
            'plan' => ['required', Rule::enum(ConfiguredPlan::enumClass())],
        ];
    }
}
