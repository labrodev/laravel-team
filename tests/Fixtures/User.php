<?php

declare(strict_types=1);

namespace Labrodev\Team\Tests\Fixtures;

use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Labrodev\Team\Concerns\HasTeams;
use Labrodev\Team\Contracts\TeamMember;
use Labrodev\Team\Models\Team;

/**
 * @property int $id
 * @property string $name
 * @property string $email
 * @property string $password
 * @property int|null $current_team_id
 * @property-read Team|null $currentTeam
 */
#[Table(name: 'users')]
final class User extends Authenticatable implements TeamMember
{
    use HasTeams;

    protected $guarded = [];
}
