<?php

namespace App\Modules\Secrets\Actions;

use App\Modules\Secrets\Models\Secret;

class DeleteSecret
{
    public function handle(Secret $secret): void
    {
        $secret->delete();
    }
}
