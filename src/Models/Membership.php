<?php

declare(strict_types=1);

namespace Labrodev\Team\Models;

use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\Pivot;
use Illuminate\Support\Carbon;
use Labrodev\Team\Contracts\TeamMember;
use Labrodev\Team\Enums\TeamRole;
use Labrodev\Team\Support\ConfiguredTeam;

/**
 * @property int $id
 * @property int $team_id
 * @property int $user_id
 * @property TeamRole $role
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read Team $team
 * @property-read Model&TeamMember $user
 */
#[Table(name: 'team_members')]
final class Membership extends Pivot
{
    /**
     * @var bool
     */
    public $incrementing = true;

    /**
     * @return BelongsTo<Team, $this>
     */
    public function team(): BelongsTo
    {
        $teamModel = ConfiguredTeam::modelClass();

        return $this->belongsTo($teamModel);
    }

    /**
     * @return BelongsTo<Model, $this>
     */
    public function user(): BelongsTo
    {
        /** @var class-string<Model> $userModel */
        $userModel = (string) config('team.user_model');

        return $this->belongsTo($userModel, 'user_id');
    }

    /**
     * @return array<string, string>
     */
    #[\Override]
    protected function casts(): array
    {
        return [
            'role' => TeamRole::class,
        ];
    }
}
