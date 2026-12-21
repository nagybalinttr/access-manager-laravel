<?php

namespace App\Modules\LegacyImport\Data;

/**
 * What the import would write, and every problem found on the way.
 * Errors block the import; warnings only report rows that are left out.
 * Messages name rows by their legacy id, never by their content.
 */
final readonly class ImportPlan
{
    /**
     * @param  list<PlannedUser>  $users
     * @param  list<PlannedCategory>  $categories
     * @param  list<PlannedSecret>  $secrets
     * @param  list<string>  $errors
     * @param  list<string>  $warnings
     */
    public function __construct(
        public array $users,
        public array $categories,
        public array $secrets,
        public array $errors,
        public array $warnings,
    ) {}

    public function hasErrors(): bool
    {
        return $this->errors !== [];
    }
}
