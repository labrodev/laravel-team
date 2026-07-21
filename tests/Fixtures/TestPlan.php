<?php

declare(strict_types=1);

namespace Labrodev\Team\Tests\Fixtures;

use Labrodev\Team\Contracts\PlanContract;

enum TestPlan: string implements PlanContract
{
    case Free = 'free';
    case Pro = 'pro';

    public function label(): string
    {
        return match ($this) {
            self::Free => 'Free',
            self::Pro => 'Pro',
        };
    }

    public function isPaid(): bool
    {
        return $this !== self::Free;
    }

    /**
     * @return array<string, mixed>
     */
    public function caps(): array
    {
        return match ($this) {
            self::Free => ['widgets' => 3, 'seats' => 1],
            self::Pro => ['widgets' => -1, 'seats' => -1],
        };
    }
}
