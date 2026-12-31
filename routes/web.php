<?php

use App\Http\Controllers\ActivityController;
use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\Auth\NewPasswordController;
use App\Http\Controllers\Auth\PasswordResetLinkController;
use App\Http\Controllers\Auth\RegisteredUserController;
use App\Http\Controllers\CashAccountController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\ExpenseController;
use App\Http\Controllers\ExpensePaymentController;
use App\Http\Controllers\FamilyMemberController;
use App\Http\Controllers\GuestController;
use App\Http\Controllers\InvitationController;
use App\Http\Controllers\InvitationShareController;
use App\Http\Controllers\InvitationTemplateController;
use App\Http\Controllers\LocaleController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\WeddingController;
use Illuminate\Support\Facades\Route;

Route::post('/locale', [LocaleController::class, 'update'])->name('locale.update');

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthenticatedSessionController::class, 'create'])->name('login');
    Route::post('/login', [AuthenticatedSessionController::class, 'store']);
    Route::get('/register', [RegisteredUserController::class, 'create'])->name('register');
    Route::post('/register', [RegisteredUserController::class, 'store']);
    Route::get('/forgot-password', [PasswordResetLinkController::class, 'create'])->name('password.request');
    Route::post('/forgot-password', [PasswordResetLinkController::class, 'store'])->name('password.email');
    Route::get('/reset-password/{token}', [NewPasswordController::class, 'create'])->name('password.reset');
    Route::post('/reset-password', [NewPasswordController::class, 'store'])->name('password.store');
});

Route::middleware(['auth', 'family'])->group(function () {
    Route::get('/', fn () => redirect()->route('dashboard'));
    Route::get('/dashboard', DashboardController::class)->name('dashboard');
    Route::get('/activity', ActivityController::class)->name('activity.index');
    Route::post('/logout', [AuthenticatedSessionController::class, 'destroy'])->name('logout');

    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::put('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::put('/profile/password', [ProfileController::class, 'updatePassword'])->name('profile.password');

    Route::get('/family', [FamilyMemberController::class, 'index'])->name('family.index');
    Route::post('/family/members', [FamilyMemberController::class, 'store'])->name('family.members.store');
    Route::put('/family/members/{member}', [FamilyMemberController::class, 'update'])->name('family.members.update');

    Route::get('/wedding', [WeddingController::class, 'edit'])->name('wedding.edit');
    Route::post('/wedding', [WeddingController::class, 'update'])->name('wedding.update');
    Route::get('/wedding/image', [WeddingController::class, 'image'])->name('wedding.image');

    Route::get('/guests', [GuestController::class, 'index'])->name('guests.index');
    Route::post('/guests', [GuestController::class, 'store'])->name('guests.store');
    Route::put('/guests/{guest}', [GuestController::class, 'update'])->name('guests.update');
    Route::delete('/guests/{guest}', [GuestController::class, 'destroy'])->name('guests.destroy');
    Route::post('/guests/import', [GuestController::class, 'import'])->name('guests.import');
    Route::post('/guests/import-contacts', [GuestController::class, 'importContacts'])->name('guests.import-contacts');
    Route::post('/guest-categories', [GuestController::class, 'storeCategory'])->name('guest-categories.store');

    Route::get('/templates', [InvitationTemplateController::class, 'index'])->name('templates.index');
    Route::post('/templates', [InvitationTemplateController::class, 'store'])->name('templates.store');
    Route::get('/templates/{template}/edit', [InvitationTemplateController::class, 'edit'])->name('templates.edit');
    Route::put('/templates/{template}', [InvitationTemplateController::class, 'update'])->name('templates.update');
    Route::delete('/templates/{template}', [InvitationTemplateController::class, 'destroy'])->name('templates.destroy');
    Route::get('/templates/{template}/image', [InvitationTemplateController::class, 'image'])->name('templates.image');

    Route::get('/invitations', [InvitationController::class, 'index'])->name('invitations.index');
    Route::post('/invitations/contacts', [InvitationController::class, 'storeContact'])->name('invitations.contacts.store');
    Route::put('/invitations/guests/{guest}/name', [InvitationController::class, 'updateName'])->name('invitations.guests.name');
    Route::get('/guests/{guest}/card', [InvitationController::class, 'card'])->name('guests.card');
    Route::post('/invitations/generate', [InvitationController::class, 'generate'])->name('invitations.generate');
    Route::get('/invitations/{invitation}/preview', [InvitationController::class, 'preview'])->name('invitations.preview');
    Route::get('/invitations/{invitation}/download', [InvitationController::class, 'download'])->name('invitations.download');

    Route::get('/share', [InvitationShareController::class, 'index'])->name('share.index');
    Route::post('/share/prepare', [InvitationShareController::class, 'prepare'])->name('share.prepare');
    Route::post('/share/guests/{guest}/start', [InvitationShareController::class, 'startGuest'])->name('share.guest.start');
    Route::post('/share/guests/{guest}/sent', [InvitationShareController::class, 'markGuestSent'])->name('share.guest.sent');
    Route::post('/share/{log}/started', [InvitationShareController::class, 'markStarted'])->name('share.started');
    Route::post('/share/{log}/confirm', [InvitationShareController::class, 'confirm'])->name('share.confirm');
    Route::post('/share/{log}/cancel', [InvitationShareController::class, 'cancel'])->name('share.cancel');
    Route::post('/share/{log}/fail', [InvitationShareController::class, 'fail'])->name('share.fail');

    Route::get('/cash', [CashAccountController::class, 'index'])->name('cash.index');
    Route::post('/cash', [CashAccountController::class, 'store'])->name('cash.store');
    Route::get('/cash/{cashAccount}', [CashAccountController::class, 'show'])->name('cash.show');
    Route::post('/cash/{cashAccount}/receipts', [CashAccountController::class, 'storeReceipt'])->name('cash.receipts.store');

    Route::get('/expenses/general', [ExpenseController::class, 'general'])->name('expenses.general');
    Route::get('/expenses/member', [ExpenseController::class, 'member'])->name('expenses.member');
    Route::post('/expenses', [ExpenseController::class, 'store'])->name('expenses.store');
    Route::get('/expenses/{expense}', [ExpenseController::class, 'show'])->name('expenses.show');
    Route::put('/expenses/{expense}', [ExpenseController::class, 'update'])->name('expenses.update');
    Route::delete('/expenses/{expense}', [ExpenseController::class, 'destroy'])->name('expenses.destroy');
    Route::post('/expenses/{expense}/attachments', [ExpenseController::class, 'storeAttachments'])->name('expenses.attachments.store');
    Route::get('/attachments/{attachment}', [ExpenseController::class, 'downloadAttachment'])->name('attachments.download');
    Route::get('/attachments/{attachment}/view', [ExpenseController::class, 'viewAttachment'])->name('attachments.view');

    Route::post('/expenses/{expense}/payments', [ExpensePaymentController::class, 'store'])->name('payments.store');
    Route::put('/payments/{payment}', [ExpensePaymentController::class, 'update'])->name('payments.update');
    Route::post('/payments/{payment}/reverse', [ExpensePaymentController::class, 'reverse'])->name('payments.reverse');

    Route::get('/reports', [ReportController::class, 'index'])->name('reports.index');
    Route::get('/reports/excel', [ReportController::class, 'excel'])->name('reports.excel');
    Route::get('/reports/pdf', [ReportController::class, 'pdf'])->name('reports.pdf');
});
