<?php

declare(strict_types=1);

namespace Labrodev\Team\Tests;

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Labrodev\Team\TeamServiceProvider;
use Labrodev\Team\Tests\Fixtures\TestPlan;
use Labrodev\Team\Tests\Fixtures\User;
use Orchestra\Testbench\TestCase as OrchestraTestCase;
use Spatie\LaravelData\LaravelDataServiceProvider;

abstract class TestCase extends OrchestraTestCase
{
    use RefreshDatabase;

    /**
     * @param  Application  $app
     * @return list<class-string>
     */
    protected function getPackageProviders($app): array
    {
        return [
            TeamServiceProvider::class,
            LaravelDataServiceProvider::class,
        ];
    }

    /**
     * @param  Application  $app
     */
    protected function defineEnvironment($app): void
    {
        $app['config']->set('team.user_model', User::class);
        $app['config']->set('team.plan_enum', TestPlan::class);
        $app['config']->set('team.free_plan', 'free');

        // The package migrations rely on cascading foreign keys.
        $app['config']->set('database.connections.testing.foreign_key_constraints', true);
    }

    protected function defineDatabaseMigrations(): void
    {
        $this->loadMigrationsFrom(__DIR__.'/Fixtures/migrations');
    }
}
