<?php

namespace App\Modules\LegacyImport\Actions;

use App\Modules\Categories\Models\Category;
use App\Modules\Identity\Models\User;
use App\Modules\LegacyImport\Data\ImportPlan;
use App\Modules\LegacyImport\Exceptions\LegacyDataException;
use App\Modules\Secrets\Models\Secret;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Writes an import plan into an empty database, in one transaction:
 * either everything is imported or nothing.
 *
 * Users get a random password nobody knows: the legacy password hashes
 * cannot be converted, so users set a new password with "Forgot your
 * password?" (D21).
 */
class ImportLegacyData
{
    /**
     * @return array{users: int, categories: int, secrets: int}
     */
    public function handle(ImportPlan $plan): array
    {
        if ($plan->hasErrors()) {
            throw new LegacyDataException('The import plan has errors: nothing was imported.');
        }

        return DB::transaction(function () use ($plan) {
            if (! $this->targetIsEmpty()) {
                throw new LegacyDataException('The database is not empty: legacy data is only imported into an empty database.');
            }

            $userIds = [];

            foreach ($plan->users as $planned) {
                $user = (new User)->forceFill([
                    'name' => $planned->name,
                    'email' => $planned->email,
                    'password' => Str::random(64),
                    'created_at' => $planned->registeredAt,
                ]);
                $user->save();

                $userIds[$planned->legacyId] = $user->id;
            }

            $categories = [];

            foreach ($plan->categories as $planned) {
                $category = (new Category(['name' => $planned->name]))
                    ->forceFill(['user_id' => $userIds[$planned->legacyUserId]]);
                $category->save();

                $categories[$planned->legacyId] = $category;
            }

            foreach ($plan->secrets as $planned) {
                $category = $categories[$planned->legacyCategoryId];

                (new Secret([
                    'title' => $planned->title,
                    'username' => $planned->username,
                    'password' => $planned->password,
                    'notes' => $planned->notes,
                ]))->forceFill([
                    'user_id' => $category->user_id,
                    'category_id' => $category->id,
                ])->save();
            }

            return [
                'users' => count($plan->users),
                'categories' => count($plan->categories),
                'secrets' => count($plan->secrets),
            ];
        });
    }

    /**
     * Whether the database has no users, categories, or secrets yet.
     */
    public function targetIsEmpty(): bool
    {
        return ! User::query()->exists() && ! Category::query()->exists() && ! Secret::query()->exists();
    }
}
