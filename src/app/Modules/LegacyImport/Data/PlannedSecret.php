<?php

namespace App\Modules\LegacyImport\Data;

use SensitiveParameter;

/**
 * A legacy secret in the new format. Holds decrypted values: never log,
 * dump, or print it.
 */
final readonly class PlannedSecret
{
    public function __construct(
        public int $legacyId,
        public int $legacyCategoryId,
        public string $title,
        #[SensitiveParameter] public ?string $username,
        #[SensitiveParameter] public string $password,
        #[SensitiveParameter] public ?string $notes,
    ) {}
}
