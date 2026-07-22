<?php

declare(strict_types=1);

namespace Labrodev\Team\Models;

use Illuminate\Database\Eloquent\Attributes\Guarded;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;
use Labrodev\Team\Enums\TeamRole;
use Labrodev\Team\Support\ConfiguredTeam;

/**
 * @property int $id
 * @property string $code
 * @property int $team_id
 * @property string $email
 * @property TeamRole $role
 * @property int $invited_by
 * @property Carbon|null $expires_at
 * @property Carbon|null $accepted_at
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read Team $team
 */
#[Table('team_invitations')]
#[Guarded(['*'])]
final class TeamInvitation extends Model
{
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
    public function inviter(): BelongsTo
    {
        /** @var class-string<Model> $userModel */
        $userModel = (string) config('team.user_model');

        return $this->belongsTo($userModel, 'invited_by');
    }

    /**
     * @return array<string, string>
     */
    #[\Override]
    protected function casts(): array
    {
        return [
            'role' => TeamRole::class,
            'expires_at' => 'datetime',
            'accepted_at' => 'datetime',
        ];
    }
}
