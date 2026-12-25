<?php

test('the admin login page renders via Filament', function () {
    $this->get('/admin/login')
        ->assertOk()
        ->assertSee('Sign in');
});
