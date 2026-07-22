<?php

declare(strict_types=1);

namespace Labrodev\Team\Actions;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Str;
use Labrodev\Team\Contracts\TeamMember;
use Labrodev\Team\Data\TeamCreateData;
use Labrodev\Team\Enums\TeamRole;
use Labrodev\Team\Events\TeamRegistered;
use Labrodev\Team\Models\Membership;
use Labrodev\Team\Models\SubscriptionPlan;
use Labrodev\Team\Models\Team;
use Labrodev\Team\Support\ConfiguredPlan;
use Labrodev\Team\Support\ConfiguredTeam;

final readonly class TeamCreate
{
    public function __invoke(Model&TeamMember $user, TeamCreateData $teamCreateData): Team
    {
        $team = DB::transaction(function () use ($user, $teamCreateData): Team {
            $freePlan = ConfiguredPlan::free();

            $team = ConfiguredTeam::new();
            $team->uuid = (string) Str::uuid();
            $team->name = $teamCreateData->name;
            $team->plan = $freePlan;
            $team->save();

            // Snapshot the free-tier caps so later plan-definition changes never
            // retro-affect existing teams.
            $subscriptionPlan = new SubscriptionPlan;
            $subscriptionPlan->team_id = $team->id;
            $subscriptionPlan->plan = $freePlan;
            $subscriptionPlan->caps = $freePlan->caps();
            $subscriptionPlan->save();

            $membership = new Membership;
            $membership->team_id = $team->id;
            $membership->user_id = (int) $user->getKey();
            $membership->role = TeamRole::Owner;
            $membership->save();

            $user->switchTeam($team);

            return $team;
        });

        Event::dispatch(new TeamRegistered($team));

        return $team;
    }
}
