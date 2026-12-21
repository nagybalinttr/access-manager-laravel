<?php

namespace App\Modules\LegacyImport\Data;

/**
 * The rows of the legacy database, as they are stored there.
 */
final readonly class LegacyData
{
    /**
     * @param  list<array{id: int, username: string, firstname: string, lastname: string, email: string, reg_date: string}>  $users
     * @param  list<array{id: int, uid: int, name: string}>  $categories
     * @param  list<array{id: int, cid: int, title: string, fields: string, value: string, comment: string}>  $secrets
     */
    public function __construct(
        public array $users,
        public array $categories,
        public array $secrets,
    ) {}
}
