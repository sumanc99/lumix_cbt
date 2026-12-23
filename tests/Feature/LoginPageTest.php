<?php

test('the login page displays email input, password input, and sign in button', function () {
    $response = $this->get(route('login'));

    $response
        ->assertOk()
        ->assertSee('Sign in')
        ->assertSee('name="email"', false)
        ->assertSee('type="email"', false)
        ->assertSee('name="password"', false)
        ->assertSee('type="password"', false)
        ->assertSee('type="submit"', false);
});
