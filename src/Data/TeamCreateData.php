<?php

declare(strict_types=1);

namespace Labrodev\Team\Data;

use Spatie\LaravelData\Data;

final class TeamCreateData extends Data
{
    public function __construct(
        public string $name,
    ) {}

    /**
     * @param  array<string, mixed>  $properties
     * @return array<string, mixed>
     */
    #[\Override]
    public static function prepareForPipeline(array $properties): array
    {
        if (isset($properties['name'])) {
            $properties['name'] = trim((string) $properties['name']);
        }

        return $properties;
    }

    /**
     * @return array<string, mixed>
     */
    public static function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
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
