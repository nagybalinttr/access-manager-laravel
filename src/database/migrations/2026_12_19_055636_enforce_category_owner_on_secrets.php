<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * A secret's category must belong to the same user as the secret (M5).
 *
 * The single-column foreign key only checks that the category exists. The
 * composite foreign key checks the (category_id, user_id) pair, so another
 * user's category is rejected by the database, not only by validation.
 */
return new class extends Migration
{
    public function up(): void
    {
        // A foreign key can only reference columns that are unique together.
        Schema::table('categories', function (Blueprint $table) {
            $table->unique(['id', 'user_id']);
        });

        Schema::table('secrets', function (Blueprint $table) {
            $table->dropForeign(['category_id']);

            // PostgreSQL 15+: "set null (category_id)" clears only the category
            // when it is deleted; a plain "set null" would clear user_id too.
            // A secret without a category (category_id null) is not checked.
            $table->foreign(['category_id', 'user_id'])
                ->references(['id', 'user_id'])
                ->on('categories')
                ->onDelete('set null (category_id)');
        });
    }

    public function down(): void
    {
        Schema::table('secrets', function (Blueprint $table) {
            $table->dropForeign(['category_id', 'user_id']);

            $table->foreign('category_id')->references('id')->on('categories')->nullOnDelete();
        });

        Schema::table('categories', function (Blueprint $table) {
            $table->dropUnique(['id', 'user_id']);
        });
    }
};
