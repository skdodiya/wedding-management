<?php

test('family member can login with phone number', function () {
    [$user] = weddingUser(['phone' => '6354749722']);

    $this->post('/login', [
        'login' => '6354749722',
        'password' => 'password',
    ])->assertRedirect('/dashboard');

    $this->assertAuthenticatedAs($user);
});

test('family member can login with country code phone number', function () {
    [$user] = weddingUser(['phone' => '6354749722']);

    $this->post('/login', [
        'login' => '916354749722',
        'password' => 'password',
    ])->assertRedirect('/dashboard');

    $this->assertAuthenticatedAs($user);
});

test('login fails with unknown phone number', function () {
    weddingUser(['phone' => '6354749722']);

    $this->from('/login')->post('/login', [
        'login' => '9999999999',
        'password' => 'password',
    ])->assertRedirect('/login')->assertSessionHasErrors('login');

    $this->assertGuest();
});
