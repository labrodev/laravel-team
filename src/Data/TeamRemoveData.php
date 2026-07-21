<?php

declare(strict_types=1);

namespace Labrodev\Team\Data;

use Spatie\LaravelData\Data;

final class TeamRemoveData extends Data
{
    public function __construct(
        public string $name,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public static function rules(): array
    {
        return [
            'name' => ['required', 'string'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public static function attributes(): array
    {
        return [
            'name' => trans('Team name'),
        ];
    }
}
