<?php

declare(strict_types=1);

namespace Labrodev\Team\Contracts;

/**
 * A refusal with no single form field (state conflict, ownership invariant).
 * Render as an error flash on redirect back — never a silent no-op.
 */
interface ProvidesFlashError
{
    public function userMessage(): string;
}
