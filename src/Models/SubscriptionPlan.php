<?php

declare(strict_types=1);

namespace Labrodev\Team\Models;

use Illuminate\Database\Eloquent\Attributes\Guarded;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;
use Labrodev\Team\Contracts\PlanContract;
use Labrodev\Team\Support\ConfiguredTeam;

/**
 * Per-team snapshot of the plan entitlements at the moment the plan was
 * applied, so later plan-definition changes never retro-affect existing teams.
 *
 * @property int $id
 * @property int $team_id
 * @property PlanContract|null $plan
 * @property array<string, mixed>|null $caps
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read Team $team
 */
#[Table('subscription_plans')]
#[Guarded(['*'])]
final class SubscriptionPlan extends Model
{
    /**
     * @return array<string, string>
     */
    #[\Override]
    protected function casts(): array
    {
        /** @var class-string $planEnum */
        $planEnum = config('team.plan_enum');

        return [
            'plan' => $planEnum,
            'caps' => 'array',
        ];
    }

    /**
     * The snapshotted cap value for an app-defined cap key; null when the key
     * is not part of the snapshot.
     */
    public function cap(string $key): mixed
    {
        return $this->caps[$key] ?? null;
    }

    /**
     * @return BelongsTo<Team, $this>
     */
    public function team(): BelongsTo
    {
        $teamModel = ConfiguredTeam::modelClass();

        return $this->belongsTo($teamModel);
    }
}
