<?php

namespace App\Services\Imports;

class ImportResult
{
    public int $created = 0;

    public int $updated = 0;

    public int $skipped = 0;

    /** @var array<int, string> */
    public array $errors = [];

    public const MAX_ERRORS = 50;

    public function error(string $message): void
    {
        $this->skipped++;
        $this->addIssue($message);
    }

    /** A non-fatal note: the row was imported but something was adjusted. */
    public function warn(string $message): void
    {
        $this->addIssue($message);
    }

    private function addIssue(string $message): void
    {
        if (count($this->errors) < self::MAX_ERRORS) {
            $this->errors[] = $message;
        } elseif (count($this->errors) === self::MAX_ERRORS) {
            $this->errors[] = 'More issues were found but are not listed.';
        }
    }
}
