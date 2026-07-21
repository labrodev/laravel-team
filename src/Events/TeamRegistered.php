<?php

declare(strict_types=1);

namespace Labrodev\Team\Events;

use Illuminate\Contracts\Events\ShouldDispatchAfterCommit;
use Labrodev\Team\Models\Team;

final readonly class TeamRegistered implements ShouldDispatchAfterCommit
{
    public function __construct(public Team $team) {}
}
