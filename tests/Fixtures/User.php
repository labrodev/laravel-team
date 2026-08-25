<?php

declare(strict_types=1);

namespace Labrodev\Team\Tests\Fixtures;

use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Labrodev\Team\Concerns\HasTeams;
use Labrodev\Team\Contracts\TeamMember;
use Labrodev\Team\Enums\TeamRole;
use Labrodev\Team\Models\Team;

/**
 * @property int $id
 * @property string $name
 * @property string $email
 * @property string $password
 * @property int|null $team_id
 * @property TeamRole|null $team_role
 * @property-read Team|null $team
 */
#[Table(name: 'users')]
final class User extends Authenticatable implements TeamMember
{
    use HasTeams;

    protected $guarded = [];

    /**
     * @return array<string, string>
     */
    #[\Override]
    protected function casts(): array
    {
        return [
            'team_role' => TeamRole::class,
        ];
    }
}
