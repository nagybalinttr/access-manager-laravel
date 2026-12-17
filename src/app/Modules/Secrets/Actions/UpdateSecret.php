<?php

namespace App\Modules\Secrets\Actions;

use App\Modules\Secrets\Models\Secret;

class UpdateSecret
{
    /**
     * @param  array{title: string, username: string|null, password: string, notes: string|null}  $fields
     */
    public function handle(Secret $secret, array $fields, ?int $categoryId): Secret
    {
        $secret->fill($fields);
        $secret->category()->associate($categoryId);
        $secret->save();

        return $secret;
    }
}
