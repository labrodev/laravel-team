<?php

declare(strict_types=1);

namespace Labrodev\Team\Data;

use Illuminate\Validation\Rule;
use Labrodev\Team\Enums\TeamRole;
use Spatie\LaravelData\Data;

final class TeamInvitationCreateData extends Data
{
    public function __construct(
        public string $email,
        public TeamRole $role,
    ) {}

    /**
     * @param  array<string, mixed>  $properties
     * @return array<string, mixed>
     */
    #[\Override]
    public static function prepareForPipeline(array $properties): array
    {
        if (isset($properties['email'])) {
            $properties['email'] = trim((string) $properties['email']);
        }

        return $properties;
    }

    /**
     * @return array<string, mixed>
     */
    public static function rules(): array
    {
        return [
            'email' => ['required', 'string', 'email', 'max:255'],
            'role' => ['required', 'string', Rule::in(array_column(TeamRole::assignable(), 'value'))],
        ];
    }

    /**
     * @return array<string, string>
     */
    public static function attributes(): array
    {
        return [
            'email' => trans('Email'),
            'role' => trans('Role'),
        ];
    }
}
