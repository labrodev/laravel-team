<?php

declare(strict_types=1);

namespace Labrodev\Team\Data;

use Illuminate\Validation\Rule;
use Labrodev\Team\Enums\TeamRole;
use Spatie\LaravelData\Data;

final class TeamMemberRoleUpdateData extends Data
{
    public function __construct(
        public TeamRole $role,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public static function rules(): array
    {
        return [
            'role' => ['required', 'string', Rule::in(array_column(TeamRole::assignable(), 'value'))],
        ];
    }

    /**
     * @return array<string, string>
     */
    public static function attributes(): array
    {
        return [
            'role' => trans('Role'),
        ];
    }
}
