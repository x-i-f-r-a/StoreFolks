<?php

namespace App\Domains;

final class DomainCheck
{
    public function __construct(public readonly bool $ok, public readonly ?string $error = null) {}

    public static function ok(): self
    {
        return new self(true);
    }

    public static function failed(string $error): self
    {
        return new self(false, $error);
    }
}
