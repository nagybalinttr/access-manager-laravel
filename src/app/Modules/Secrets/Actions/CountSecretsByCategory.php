<?php

namespace App\Modules\Secrets\Actions;

use App\Modules\Identity\Models\User;
use App\Modules\Secrets\Models\Secret;

class CountSecretsByCategory
{
    /**
     * The number of the user's secrets in each of their categories, and
     * without a category. Categories without secrets are left out.
     *
     * @return array{categories: array<int, int>, none: int}
     */
    public function handle(User $user): array
    {
        $rows = Secret::query()
            ->whereBelongsTo($user)
            ->toBase()
            ->selectRaw('category_id, count(*) as count')
            ->groupBy('category_id')
            ->get();

        $categories = [];
        $none = 0;

        foreach ($rows as $row) {
            if ($row->category_id === null) {
                $none = (int) $row->count;
            } else {
                $categories[(int) $row->category_id] = (int) $row->count;
            }
        }

        return ['categories' => $categories, 'none' => $none];
    }
}
