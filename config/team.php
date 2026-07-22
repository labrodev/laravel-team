<?php

declare(strict_types=1);
use Labrodev\Team\Models\Team;

return [

    /*
    |--------------------------------------------------------------------------
    | User model
    |--------------------------------------------------------------------------
    |
    | The application's user model. It must use the Labrodev\Team\Concerns\HasTeams
    | trait (which satisfies the Labrodev\Team\Contracts\TeamMember contract).
    |
    */

    'user_model' => env('TEAM_USER_MODEL', 'App\\Models\\User'),

    /*
    |--------------------------------------------------------------------------
    | Team model
    |--------------------------------------------------------------------------
    |
    | The team model class. Defaults to the package model; substitute a subclass
    | to attach provider traits (e.g. a Billable team from an adapter package).
    |
    */

    'team_model' => Team::class,

    /*
    |--------------------------------------------------------------------------
    | Plan enum
    |--------------------------------------------------------------------------
    |
    | The application's plan enum. It must be a string-backed enum implementing
    | Labrodev\Team\Contracts\PlanContract. `free_plan` is the backing value of
    | the case assigned to newly created teams (its caps() are snapshotted onto
    | the team's subscription plan row).
    |
    */

    'plan_enum' => null,

    'free_plan' => 'free',

    /*
    |--------------------------------------------------------------------------
    | Sandbox bypass
    |--------------------------------------------------------------------------
    |
    | When enabled, plan checkout skips the billing gateway entirely and applies
    | the target plan directly — for local/sandbox environments without a
    | configured payment provider.
    |
    */

    'sandbox' => (bool) env('TEAM_SANDBOX', false),

    /*
    |--------------------------------------------------------------------------
    | Plan page route
    |--------------------------------------------------------------------------
    |
    | Route name the checkout outcome redirects back to after a non-external
    | plan change (sandbox apply, swap, downgrade).
    |
    */

    'plan_route' => 'account.plan',

    /*
    |--------------------------------------------------------------------------
    | Invitations
    |--------------------------------------------------------------------------
    */

    'invitation_expiry_days' => 7,

];
