<?php

namespace App\Modules\LegacyImport\Data;

final readonly class PlannedCategory
{
    public function __construct(
        public int $legacyId,
        public int $legacyUserId,
        public string $name,
    ) {}
}
