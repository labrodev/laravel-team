<?php

declare(strict_types=1);

namespace Labrodev\Team\Support;

use Labrodev\Team\Models\Team;

/**
 * Resolves the team model class from the `team` config. The base model is a
 * deliberate extension point: adapter packages (e.g. labrodev/laravel-team-paddle)
 * or applications may substitute a subclass — typically to attach a payment
 * provider's Billable trait — via `team.team_model`.
 */
final readonly class ConfiguredTeam
{
    /**
     * @return class-string<Team>
     */
    public static function modelClass(): string
    {
        /** @var class-string<Team> $teamModel */
        $teamModel = config('team.team_model', Team::class);

        return $teamModel;
    }

    public static function new(): Team
    {
        $teamModel = self::modelClass();

        return new $teamModel;
    }
}
