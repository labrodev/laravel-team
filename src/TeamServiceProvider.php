<?php

declare(strict_types=1);

namespace Labrodev\Team;

use Illuminate\Database\Eloquent\Relations\Relation;
use Labrodev\Team\Models\Team;
use Labrodev\Team\Support\ConfiguredTeam;
use Spatie\LaravelPackageTools\Package;
use Spatie\LaravelPackageTools\PackageServiceProvider;

/**
 * Registers the team config, publishable migrations, and the `team` morph alias
 * (polymorphic rows — e.g. a billing provider's billable_type — must never depend
 * on this package's class FQCNs).
 */
class TeamServiceProvider extends PackageServiceProvider
{
    public function configurePackage(Package $package): void
    {
        $package
            ->name('team')
            ->hasConfigFile()
            ->hasMigrations([
                'create_teams_table',
                'create_team_members_table',
                'create_team_invitations_table',
                'create_subscription_plans_table',
            ]);
    }

    public function packageBooted(): void
    {
        Relation::morphMap([
            'team' => ConfiguredTeam::modelClass(),
        ]);
    }
}
