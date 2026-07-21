<?php

declare(strict_types=1);

namespace Labrodev\Team\Actions;

use Labrodev\Team\Models\TeamInvitation;

final readonly class TeamInvitationRemove
{
    public function __invoke(TeamInvitation $teamInvitation): void
    {
        $teamInvitation->delete();
    }
}
