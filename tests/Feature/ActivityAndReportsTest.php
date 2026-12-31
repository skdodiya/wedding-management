<?php

use App\Models\Expense;
use App\Models\User;
use App\Services\ExpensePaymentService;

test('family members can view activity history', function () {
    [$user] = weddingUser();

    $this->actingAs($user)->get('/activity')->assertOk();
});

test('viewer cannot delete expenses', function () {
    [$owner, $family, $wedding] = weddingUser();
    $expense = Expense::factory()->create([
        'wedding_id' => $wedding->id,
        'created_by' => $owner->id,
    ]);

    $viewer = User::factory()->create(['current_family_id' => $family->id]);
    $family->members()->attach($viewer->id, ['role' => 'viewer', 'is_active' => true]);

    $this->actingAs($viewer)->delete("/expenses/{$expense->id}")->assertForbidden();
});

test('locale can be switched to gujarati', function () {
    [$user] = weddingUser();

    $this->actingAs($user)
        ->from('/dashboard')
        ->post('/locale', ['locale' => 'gu'])
        ->assertRedirect('/dashboard');

    expect($user->fresh()->locale)->toBe('gu');
});

test('expense reports can be exported', function () {
    [$user, $family, $wedding] = weddingUser();
    $expense = Expense::factory()->create([
        'wedding_id' => $wedding->id,
        'created_by' => $user->id,
        'total_deal_amount' => '150000.00',
    ]);
    app(ExpensePaymentService::class)->addPayment($expense, [
        'amount' => '10000.00',
        'payment_date' => now()->toDateString(),
        'payment_mode' => 'upi',
        'is_advance' => true,
    ], $user);

    $this->actingAs($user)->get('/reports/excel')->assertOk();
    $this->actingAs($user)->get('/reports/pdf')->assertOk();
});
