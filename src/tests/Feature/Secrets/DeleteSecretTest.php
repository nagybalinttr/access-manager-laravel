<?php

use App\Modules\Identity\Models\User;
use App\Modules\Secrets\Models\Secret;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('deletes the secret', function () {
    $secret = Secret::factory()->create();

    $this->actingAs($secret->user)
        ->delete(route('secrets.destroy', $secret))
        ->assertRedirect(route('secrets.index'))
        ->assertSessionHas('status', 'Secret deleted.');

    expect(Secret::count())->toBe(0);
});

it('forbids deleting the secret of another user', function () {
    $secret = Secret::factory()->create();

    $this->actingAs(User::factory()->create())
        ->delete(route('secrets.destroy', $secret))
        ->assertForbidden();

    expect(Secret::count())->toBe(1);
});
