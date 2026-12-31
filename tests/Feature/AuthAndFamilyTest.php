<?php

use App\Models\Family;
use App\Models\User;

test('owner can login and open dashboard', function () {
    [$user] = weddingUser();

    $this->post('/login', [
        'email' => $user->email,
        'password' => 'password',
    ])->assertRedirect('/dashboard');

    $this->actingAs($user)->get('/dashboard')->assertOk();
});

test('registration creates one family and wedding', function () {
    $this->post('/register', [
        'name' => 'Owner',
        'email' => 'owner@example.com',
        'password' => 'password',
        'password_confirmation' => 'password',
        'family_name' => 'Shah Family',
        'bride_name' => 'Asha',
        'groom_name' => 'Dev',
    ])->assertRedirect('/dashboard');

    expect(Family::query()->count())->toBe(1);
    $this->assertDatabaseHas('weddings', ['bride_name' => 'Asha', 'groom_name' => 'Dev']);
});

test('viewer cannot create guests', function () {
    [$owner, $family, $wedding] = weddingUser();
    $viewer = User::factory()->create(['current_family_id' => $family->id]);
    $family->members()->attach($viewer->id, ['role' => 'viewer', 'is_active' => true]);

    $this->actingAs($viewer)->post('/guests', [
        'name' => 'Guest One',
        'invitation_name' => 'Guest One',
        'mobile' => '9811111111',
    ])->assertForbidden();
});

test('admin can add a family member', function () {
    [$owner] = weddingUser();

    $this->actingAs($owner)->post('/family/members', [
        'name' => 'Member One',
        'email' => 'member@example.com',
        'password' => 'password',
        'role' => 'member',
    ])->assertRedirect();

    $this->assertDatabaseHas('users', ['email' => 'member@example.com']);
});
