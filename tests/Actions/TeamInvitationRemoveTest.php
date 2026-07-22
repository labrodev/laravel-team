<?php

declare(strict_types=1);

use Labrodev\Team\Actions\TeamInvitationRemove;
use Labrodev\Team\Models\TeamInvitation;

test('it deletes the invitation', function () {
    $owner = makeUserWithTeam();
    $teamInvitation = makeTeamInvitation(
        team: teamOf($owner),
        inviter: $owner,
    );

    app(TeamInvitationRemove::class)(teamInvitation: $teamInvitation);

    expect(TeamInvitation::query()->whereKey($teamInvitation->id)->exists())->toBeFalse();
});
