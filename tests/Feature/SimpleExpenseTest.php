<?php

use App\Models\Expense;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

test('simple general expense can be added without payment tracking', function () {
    Storage::fake('local');
    [$user, $family, $wedding] = weddingUser();

    $this->actingAs($user)->post('/expenses', [
        'name' => 'Tea stall',
        'expense_type' => 'general',
        'amount' => '2500.00',
        'expense_date' => '2026-12-15',
        'description' => 'Evening tea',
        'attachments' => [
            UploadedFile::fake()->image('bill.jpg'),
            UploadedFile::fake()->create('invoice.pdf', 120, 'application/pdf'),
        ],
    ])->assertRedirect();

    $expense = Expense::query()->where('name', 'Tea stall')->first();
    expect($expense)->not->toBeNull();
    expect($expense->total_deal_amount)->toBe('2500.00');
    expect($expense->attachments)->toHaveCount(2);

    $this->actingAs($user)->get('/expenses/general')
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('Expenses/General')
            ->where('total', '2500.00')
            ->where('expenses.data.0.name', 'Tea stall')
            ->where('expenses.data.0.remaining_amount', '2500.00')
        );
});

test('member expense requires at least one family member', function () {
    [$user] = weddingUser();

    $this->actingAs($user)->post('/expenses', [
        'name' => 'Clothes',
        'expense_type' => 'member',
        'amount' => '8000.00',
        'expense_date' => '2026-12-16',
    ])->assertSessionHasErrors('member_ids');
});

test('member expense can belong to more than one family member', function () {
    [$owner, $family, $wedding] = weddingUser();
    $member = User::factory()->create(['current_family_id' => $family->id, 'name' => 'Tushar']);
    $family->members()->attach($member->id, ['role' => 'member', 'is_active' => true]);

    $this->actingAs($owner)->post('/expenses', [
        'name' => 'Safa',
        'expense_type' => 'member',
        'amount' => '3000.00',
        'expense_date' => '2026-12-18',
        'member_ids' => [$owner->id, $member->id],
        'description' => 'Family safa',
    ])->assertRedirect();

    $expense = Expense::query()->where('name', 'Safa')->first();
    expect($expense->members()->pluck('users.id')->all())->toEqualCanonicalizing([$owner->id, $member->id]);

    $this->actingAs($owner)->get('/expenses/member')
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->where('expenses.data.0.name', 'Safa')
            ->has('expenses.data.0.members', 2)
        );
});

test('member from another family cannot be attached to an expense', function () {
    [$owner] = weddingUser();
    [$other] = weddingUser(['email' => 'second@wedding.test']);

    $this->actingAs($owner)->post('/expenses', [
        'name' => 'Wrong member',
        'expense_type' => 'member',
        'amount' => '1000.00',
        'expense_date' => '2026-12-18',
        'member_ids' => [$other->id],
    ])->assertSessionHasErrors('member_ids');
});

test('viewer cannot add an expense', function () {
    [$owner, $family] = weddingUser();
    $viewer = User::factory()->create(['current_family_id' => $family->id]);
    $family->members()->attach($viewer->id, ['role' => 'viewer', 'is_active' => true]);

    $this->actingAs($viewer)->post('/expenses', [
        'name' => 'Viewer expense',
        'expense_type' => 'general',
        'amount' => '100.00',
        'expense_date' => now()->toDateString(),
    ])->assertForbidden();
});
