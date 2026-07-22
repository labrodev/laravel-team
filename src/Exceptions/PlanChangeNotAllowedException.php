<?php

declare(strict_types=1);

namespace Labrodev\Team\Exceptions;

use Labrodev\Team\Contracts\ProvidesFlashError;
use RuntimeException;

final class PlanChangeNotAllowedException extends RuntimeException implements ProvidesFlashError
{
    private function __construct(string $message)
    {
        parent::__construct($message);
    }

    public static function make(): self
    {
        return new self('The requested plan change is not allowed for this team.');
    }

    public function userMessage(): string
    {
        return trans('Plan change is not allowed.');
    }
}
