<?php

namespace App\Providers;

use App\Models\CashAccount;
use App\Models\Expense;
use App\Models\ExpensePayment;
use App\Models\Family;
use App\Models\Guest;
use App\Models\InvitationTemplate;
use App\Models\Wedding;
use App\Policies\CashAccountPolicy;
use App\Policies\ExpensePaymentPolicy;
use App\Policies\ExpensePolicy;
use App\Policies\FamilyPolicy;
use App\Policies\GuestPolicy;
use App\Policies\InvitationTemplatePolicy;
use App\Policies\WeddingPolicy;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        Gate::policy(Family::class, FamilyPolicy::class);
        Gate::policy(Wedding::class, WeddingPolicy::class);
        Gate::policy(Guest::class, GuestPolicy::class);
        Gate::policy(InvitationTemplate::class, InvitationTemplatePolicy::class);
        Gate::policy(Expense::class, ExpensePolicy::class);
        Gate::policy(ExpensePayment::class, ExpensePaymentPolicy::class);
        Gate::policy(CashAccount::class, CashAccountPolicy::class);
    }
}
