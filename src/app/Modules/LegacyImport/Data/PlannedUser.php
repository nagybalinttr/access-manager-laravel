<?php

namespace App\Modules\LegacyImport\Data;

final readonly class PlannedUser
{
    public function __construct(
        public int $legacyId,
        public string $name,
        public string $email,
        public string $registeredAt,
    ) {}
}
