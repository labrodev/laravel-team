<?php

declare(strict_types=1);

namespace Labrodev\Team\Actions;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Labrodev\Team\Contracts\TeamMember;
use Labrodev\Team\Data\TeamRemoveData;
use Labrodev\Team\Exceptions\TeamNameMismatchException;
use Labrodev\Team\Models\Team;

final readonly class TeamRemove
{
    public function __invoke(Team $team, Model&TeamMember $user, TeamRemoveData $teamRemoveData): void
    {
        if ($teamRemoveData->name !== $team->name) {
            throw TeamNameMismatchException::make($team);
        }

        $fallbackTeam = $user->isCurrentTeam($team)
            ? $user->fallbackTeam($team)
            : null;

        DB::transaction(function () use ($user, $team): void {
            // The affected-users read goes through the configured application
            // user model directly; a config-driven model cannot have a package
            // Query class.
            /** @var class-string<Model&TeamMember> $userModel */
            $userModel = (string) config('team.user_model');

            $userModel::query()
                ->where('current_team_id', '=', $team->id)
                ->where('id', '!=', $user->getKey())
                ->each(function (Model $affectedUser) use ($team): void {
                    if (! $affectedUser instanceof TeamMember) {
                        return;
                    }

                    $affectedFallbackTeam = $affectedUser->fallbackTeam($team);

                    if ($affectedFallbackTeam instanceof Team) {
                        $affectedUser->switchTeam($affectedFallbackTeam);
                    }
                });

            $team->invitations()->delete();
            $team->memberships()->delete();
            $team->delete();
        });

        if ($fallbackTeam instanceof Team) {
            $user->switchTeam($fallbackTeam);
        }
    }
}
