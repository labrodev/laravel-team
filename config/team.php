<?php

declare(strict_types=1);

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
