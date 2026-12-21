<?php

namespace App\Modules\LegacyImport\Actions;

use App\Modules\LegacyImport\Data\LegacyData;
use Illuminate\Support\Facades\DB;

/**
 * Reads the legacy tables from the legacy-db container (connection
 * "legacy"). Only reads.
 */
class ReadLegacyData
{
    public function handle(): LegacyData
    {
        $connection = DB::connection('legacy');

        $users = $connection->table('users')
            ->orderBy('id')
            ->get(['id', 'username', 'firstname', 'lastname', 'email', 'reg_date'])
            ->map(fn (object $row) => [
                'id' => (int) $row->id,
                'username' => (string) $row->username,
                'firstname' => (string) $row->firstname,
                'lastname' => (string) $row->lastname,
                'email' => (string) $row->email,
                'reg_date' => (string) $row->reg_date,
            ])->values()->all();

        $categories = $connection->table('categories')
            ->orderBy('id')
            ->get(['id', 'uid', 'name'])
            ->map(fn (object $row) => [
                'id' => (int) $row->id,
                'uid' => (int) $row->uid,
                'name' => (string) $row->name,
            ])->values()->all();

        $secrets = $connection->table('passwords')
            ->orderBy('id')
            ->get(['id', 'cid', 'title', 'fields', 'value', 'comment'])
            ->map(fn (object $row) => [
                'id' => (int) $row->id,
                'cid' => (int) $row->cid,
                'title' => (string) $row->title,
                'fields' => (string) $row->fields,
                'value' => (string) $row->value,
                'comment' => (string) $row->comment,
            ])->values()->all();

        return new LegacyData($users, $categories, $secrets);
    }
}
