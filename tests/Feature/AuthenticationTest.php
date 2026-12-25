<?php

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('guests are redirected to Filament login when visiting admin panel', function () {
    $this->get('/admin')->assertRedirect('/admin/login');
});

test('authenticated administrators can access the Filament admin panel', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->get('/admin')
        ->assertOk();
});

test('authenticated administrators can sign out of the Filament admin panel', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->post('/admin/logout')
        ->assertRedirect('/admin/login');

    $this->assertGuest();
});
