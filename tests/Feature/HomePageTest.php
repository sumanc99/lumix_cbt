<?php

test('the home page displays sign in link, access code input, and start button', function () {
    $response = $this->get(route('home'));

    $response
        ->assertOk()
        ->assertSee('Lumix CBT')
        ->assertSee('Sign in')
        ->assertSee('href="'.route('login').'"', false)
        ->assertSee('name="access_code"', false)
        ->assertSee('Start');
});
