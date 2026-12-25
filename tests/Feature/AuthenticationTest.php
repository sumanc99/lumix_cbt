<?php

use App\Models\Cbt;
use App\Models\Student;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('users can authenticate using the login screen', function () {
    $user = User::factory()->create();

    $response = $this->post(route('login.store'), [
        'email' => $user->email,
        'password' => 'password',
    ]);

    $this->assertAuthenticatedAs($user);
    $response->assertRedirect(route('dashboard'));
});

test('users cannot authenticate with an invalid password', function () {
    $user = User::factory()->create();

    $response = $this->from(route('login'))->post(route('login.store'), [
        'email' => $user->email,
        'password' => 'wrong-password',
    ]);

    $this->assertGuest();
    $response
        ->assertRedirect(route('login'))
        ->assertSessionHasErrors('email');
});

test('login requires email and password', function () {
    $response = $this->from(route('login'))->post(route('login.store'), [
        'email' => '',
        'password' => '',
    ]);

    $this->assertGuest();
    $response
        ->assertRedirect(route('login'))
        ->assertSessionHasErrors(['email', 'password']);
});

test('authenticated users are redirected away from the login page', function () {
    $user = User::factory()->create();

    $response = $this->actingAs($user)->get(route('login'));

    $response->assertRedirect(route('dashboard'));
});

test('guests are redirected to login when visiting the dashboard', function () {
    $response = $this->get(route('dashboard'));

    $response->assertRedirect(route('login'));
});

test('authenticated users can view the dashboard with students and cbt cards', function () {
    $user = User::factory()->create(['name' => 'Jane Doe']);
    Student::factory()->count(3)->create();
    Cbt::factory()->count(2)->create();

    $response = $this->actingAs($user)->get(route('dashboard'));

    $response
        ->assertOk()
        ->assertSee('Welcome, Jane Doe')
        ->assertSee('Students')
        ->assertSee('3')
        ->assertSee('CBT')
        ->assertSee('2')
        ->assertSee('Sign out');
});

test('authenticated users can sign out', function () {
    $user = User::factory()->create();

    $response = $this->actingAs($user)->post(route('logout'));

    $this->assertGuest();
    $response->assertRedirect(route('home'));
});

test('home page shows dashboard link for authenticated users', function () {
    $user = User::factory()->create();

    $response = $this->actingAs($user)->get(route('home'));

    $response
        ->assertOk()
        ->assertSee('Dashboard')
        ->assertSee('href="'.route('dashboard').'"', false)
        ->assertDontSee('Sign in');
});
