<?php

namespace App\Packages;

use RuntimeException;

/** A package manifest failed validation. Carries every problem found, so a developer can fix them in one go. */
class InvalidPackage extends RuntimeException
{
    /** @param array<int, string> $errors */
    public function __construct(public array $errors)
    {
        parent::__construct(implode(' ', $errors));
    }
}
