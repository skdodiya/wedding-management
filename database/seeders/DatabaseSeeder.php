<?php

namespace Database\Seeders;

use App\Enums\FamilyRole;
use App\Models\Expense;
use App\Models\ExpenseCategory;
use App\Models\Family;
use App\Models\Guest;
use App\Models\GuestCategory;
use App\Models\User;
use App\Models\Vendor;
use App\Models\Wedding;
use App\Services\ExpensePaymentService;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        if (Family::query()->exists()) {
            return;
        }

        $owner = User::query()->create([
            'name' => 'Family Owner',
            'email' => 'owner@wedding.test',
            'phone' => '9876543210',
            'password' => 'password',
            'locale' => 'en',
            'is_active' => true,
        ]);

        $family = Family::query()->create([
            'name' => 'Patel Family',
            'owner_user_id' => $owner->id,
        ]);

        $family->members()->attach($owner->id, ['role' => FamilyRole::Owner->value, 'is_active' => true]);
        $owner->forceFill(['current_family_id' => $family->id])->save();

        $wedding = Wedding::query()->create([
            'family_id' => $family->id,
            'bride_name' => 'Priya',
            'groom_name' => 'Rahul',
            'wedding_date' => now()->addMonths(2)->toDateString(),
            'venue' => 'Shree Hall',
            'address' => 'Ahmedabad',
            'contact_details' => '9876543210',
            'created_by' => $owner->id,
            'updated_by' => $owner->id,
        ]);

        $category = GuestCategory::query()->create(['wedding_id' => $wedding->id, 'name' => 'Family']);
        Guest::query()->create([
            'wedding_id' => $wedding->id,
            'guest_category_id' => $category->id,
            'name' => 'Rahul Patel',
            'invitation_name' => 'શ્રી રાહુલભાઈ પટેલ તથા પરિવાર',
            'mobile' => '919898989898',
            'mobile_normalized' => '919898989898',
            'family_group' => 'Patel',
            'created_by' => $owner->id,
            'updated_by' => $owner->id,
        ]);

        $expenseCategory = ExpenseCategory::query()->create([
            'wedding_id' => $wedding->id,
            'expense_type' => 'general',
            'name' => 'Photography',
        ]);
        $vendor = Vendor::query()->create(['wedding_id' => $wedding->id, 'name' => 'Lens Studio']);
        $expense = Expense::query()->create([
            'wedding_id' => $wedding->id,
            'expense_type' => 'general',
            'expense_category_id' => $expenseCategory->id,
            'vendor_id' => $vendor->id,
            'name' => 'Photography',
            'total_deal_amount' => '150000.00',
            'paid_by_user_id' => $owner->id,
            'created_by' => $owner->id,
            'updated_by' => $owner->id,
            'expense_date' => now()->toDateString(),
            'due_date' => now()->addDays(20)->toDateString(),
        ]);

        app(ExpensePaymentService::class)->addPayment($expense, [
            'amount' => '10000.00',
            'payment_date' => now()->toDateString(),
            'payment_mode' => 'upi',
            'is_advance' => true,
            'notes' => 'Advance',
        ], $owner);
    }
}
