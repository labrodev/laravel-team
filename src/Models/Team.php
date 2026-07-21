<?php

declare(strict_types=1);

namespace Labrodev\Team\Models;

use Illuminate\Database\Eloquent\Attributes\Guarded;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;
use Labrodev\Team\Contracts\PlanContract;
use Labrodev\Team\Contracts\TeamMember;
use Labrodev\Team\Enums\TeamRole;

/**
 * @property int $id
 * @property string $uuid
 * @property string $name
 * @property PlanContract|null $plan
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property Carbon|null $deleted_at
 * @property-read SubscriptionPlan|null $subscriptionPlan
 * @property-read Collection<int, Membership> $memberships
 * @property-read Collection<int, TeamInvitation> $invitations
 */
// Deliberately non-final: adapter packages substitute a subclass via config('team.team_model')
// (e.g. a Billable team). All package internals resolve the class through ConfiguredTeam.
#[Table('teams')]
#[Guarded(['*'])]
class Team extends Model
{
    use SoftDeletes;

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
        ];
    }

    /**
     * Pinned so configured subclasses (config('team.team_model'), e.g. a Billable
     * team from an adapter package) keep resolving relations via team_id instead
     * of a subclass-derived foreign key.
     */
    #[\Override]
    public function getForeignKey(): string
    {
        return 'team_id';
    }

    /**
     * @return HasOne<SubscriptionPlan, $this>
     */
    public function subscriptionPlan(): HasOne
    {
        return $this->hasOne(SubscriptionPlan::class);
    }

    /**
     * The member holding the Owner role.
     *
     * @return (Model&TeamMember)|null
     */
    public function owner(): (Model&TeamMember)|null
    {
        /** @var (Model&TeamMember)|null $owner */
        $owner = $this->members()
            ->wherePivot('role', TeamRole::Owner->value)
            ->first();

        return $owner;
    }

    /**
     * @return BelongsToMany<Model, $this, Membership, 'pivot'>
     */
    public function members(): BelongsToMany
    {
        /** @var class-string<Model> $userModel */
        $userModel = (string) config('team.user_model');

        return $this->belongsToMany($userModel, 'team_members', 'team_id', 'user_id')
            ->using(Membership::class)
            ->withPivot(['role'])
            ->withTimestamps();
    }

    /**
     * @return HasMany<Membership, $this>
     */
    public function memberships(): HasMany
    {
        return $this->hasMany(Membership::class);
    }

    /**
     * @return HasMany<TeamInvitation, $this>
     */
    public function invitations(): HasMany
    {
        return $this->hasMany(TeamInvitation::class);
    }
}
