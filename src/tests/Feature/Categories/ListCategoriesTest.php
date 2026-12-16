<?php

use Inertia\Testing\AssertableInertia as Assert;

it('renders the categories page', function () {
    $this->get(route('categories.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Categories/Index')
            ->has('categories', 0)
        );
});
