<?php

use Inertia\Testing\AssertableInertia as Assert;

test('the home page renders the React Inertia access code entry page', function () {
    $this->get(route('home'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Home')
            ->where('adminLoginUrl', '/admin/login')
        );
});
