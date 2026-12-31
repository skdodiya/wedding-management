<?php

namespace App\Console\Commands;

use App\Enums\FamilyRole;
use App\Models\ActivityLog;
use App\Models\CashAccount;
use App\Models\CashReceipt;
use App\Models\Expense;
use App\Models\ExpenseAttachment;
use App\Models\ExpenseCashAllocation;
use App\Models\ExpenseCategory;
use App\Models\ExpensePayment;
use App\Models\ExpensePaymentAudit;
use App\Models\Family;
use App\Models\Guest;
use App\Models\GuestCategory;
use App\Models\Invitation;
use App\Models\InvitationGeneration;
use App\Models\InvitationSendLog;
use App\Models\InvitationTemplate;
use App\Models\User;
use App\Models\Vendor;
use App\Models\Wedding;
use App\Support\PhoneNormalizer;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use Intervention\Image\Drivers\Gd\Driver;
use Intervention\Image\ImageManager;

#[Signature('wedding:install-live')]
#[Description('Replace demo data with Vivek and Unnati wedding details and family logins')]
class InstallLiveWeddingCommand extends Command
{
    public function handle(): int
    {
        $family = Family::query()->first();
        $wedding = $family?->wedding;

        if (! $family || ! $wedding) {
            $this->error('Create the family account first.');

            return self::FAILURE;
        }

        DB::transaction(function () use ($family, $wedding): void {
            $this->clearDemoRecords($wedding);
            $owner = $this->syncMembers($family);
            $this->syncWedding($wedding, $owner);
            $this->syncTemplate($wedding, $owner);
            $this->syncFamilyGuests($wedding, $owner);
        });

        $this->info('Live wedding details and family logins are ready.');

        return self::SUCCESS;
    }

    private function clearDemoRecords(Wedding $wedding): void
    {
        $guestIds = Guest::withTrashed()->where('wedding_id', $wedding->id)->pluck('id');
        $invitationIds = Invitation::query()->where('wedding_id', $wedding->id)->pluck('id');
        $expenseIds = Expense::withTrashed()->where('wedding_id', $wedding->id)->pluck('id');
        $paymentIds = ExpensePayment::query()->whereIn('expense_id', $expenseIds)->pluck('id');
        $accountIds = CashAccount::withTrashed()->where('wedding_id', $wedding->id)->pluck('id');

        InvitationSendLog::query()->where('wedding_id', $wedding->id)->delete();
        InvitationGeneration::query()->whereIn('invitation_id', $invitationIds)->delete();
        Invitation::query()->where('wedding_id', $wedding->id)->delete();
        Guest::withTrashed()->where('wedding_id', $wedding->id)->forceDelete();
        GuestCategory::query()->where('wedding_id', $wedding->id)->delete();

        ExpenseAttachment::query()->whereIn('expense_id', $expenseIds)->delete();
        ExpensePaymentAudit::query()->whereIn('expense_payment_id', $paymentIds)->delete();
        ExpensePayment::query()->whereIn('expense_id', $expenseIds)->delete();
        ExpenseCashAllocation::query()->whereIn('expense_id', $expenseIds)->delete();
        DB::table('expense_user')->whereIn('expense_id', $expenseIds)->delete();
        Expense::withTrashed()->where('wedding_id', $wedding->id)->forceDelete();
        ExpenseCategory::query()->where('wedding_id', $wedding->id)->delete();
        Vendor::query()->where('wedding_id', $wedding->id)->delete();

        CashReceipt::query()->whereIn('cash_account_id', $accountIds)->delete();
        CashAccount::withTrashed()->where('wedding_id', $wedding->id)->forceDelete();
        ActivityLog::query()->where('family_id', $wedding->family_id)->delete();
    }

    private function syncMembers(Family $family): User
    {
        $members = [
            [
                'name' => 'Tushar Dineshbhai Nayi',
                'phone' => '7096624945',
                'password' => 'Tushar@123',
                'role' => FamilyRole::Owner,
            ],
            [
                'name' => 'Vivek Arvindbhai Nayi',
                'phone' => '6354749722',
                'password' => 'Vivek@123',
                'role' => FamilyRole::Admin,
            ],
            [
                'name' => 'Sonalben Arvindbhai Nayi',
                'phone' => '8780804019',
                'password' => 'Sonal@123',
                'role' => FamilyRole::Member,
            ],
            [
                'name' => 'Mittal Arvindbhai Nayi',
                'phone' => '8200296470',
                'password' => 'Mittal@123',
                'role' => FamilyRole::Member,
            ],
            [
                'name' => 'Minesh Anilbhai Nayi',
                'phone' => '8758240385',
                'password' => 'Minesh@123',
                'role' => FamilyRole::Member,
            ],
        ];

        $keptIds = [];
        $owner = null;

        foreach ($members as $member) {
            $email = $member['phone'].'@mangalparinay.local';
            $user = User::query()->where('phone', $member['phone'])->orWhere('email', $email)->first()
                ?? ($member['role'] === FamilyRole::Owner ? User::query()->find($family->owner_user_id) : null)
                ?? new User;

            $user->fill([
                'name' => $member['name'],
                'email' => $email,
                'phone' => $member['phone'],
                'password' => $member['password'],
                'locale' => 'gu',
                'is_active' => true,
                'current_family_id' => $family->id,
            ])->save();

            $family->members()->syncWithoutDetaching([
                $user->id => [
                    'role' => $member['role']->value,
                    'is_active' => true,
                ],
            ]);
            $family->members()->updateExistingPivot($user->id, [
                'role' => $member['role']->value,
                'is_active' => true,
            ]);

            $keptIds[] = $user->id;

            if ($member['role'] === FamilyRole::Owner) {
                $owner = $user;
            }
        }

        $family->forceFill([
            'name' => 'નાયી પરિવાર',
            'owner_user_id' => $owner->id,
        ])->save();

        $family->members()->whereNotIn('users.id', $keptIds)->get()->each(function (User $user) use ($family): void {
            $family->members()->detach($user->id);
            $user->delete();
        });

        return $owner;
    }

    private function syncWedding(Wedding $wedding, User $owner): void
    {
        $source = storage_path('app/live/wedding-card.png');
        $path = 'weddings/'.$wedding->id.'/kankotri.png';

        if (is_file($source)) {
            Storage::disk('local')->put($path, File::get($source));
        }

        $wedding->update([
            'bride_name' => 'ઉન્નતિ',
            'groom_name' => 'વિવેક',
            'wedding_date' => '2027-02-02',
            'venue' => 'Empire The Salon, સરગાસણ, ગાંધીનગર',
            'address' => 'લીંબચ માતાની વાડી, સેક્ટર-૧૩, ગાંધીનગર',
            'contact_details' => '8758240385, 9909829852',
            'description' => implode("\n", [
                '॥ શ્રી બ્રહ્માણી માતાય નમઃ ॥',
                '॥ મંગલ પરિણય ॥',
                'ચિ. વિવેક અને ચિ. ઉન્નતિના શુભ લગ્ન',
                'તા. ૨-૨-૨૦૨૭ મંગળવાર',
                'ભોજન સમારંભ: તા. ૧-૨-૨૦૨૭ સોમવાર, સવારે ૧૧-૦૦ કલાકથી',
                'રાસ ગરબા: તા. ૧-૨-૨૦૨૭ સોમવાર, રાત્રે ૧૦-૦૦ કલાકે',
                'સ્થળ: Empire The Salon સરગાસણ, ગાંધીનગર',
                'નિમંત્રક: શ્રી જયંતીભાઈ કરશનભાઈ નાયી પરિવાર',
            ]),
            'image_path' => Storage::disk('local')->exists($path) ? $path : $wedding->image_path,
            'updated_by' => $owner->id,
        ]);
    }

    private function syncTemplate(Wedding $wedding, User $owner): void
    {
        $source = storage_path('app/private/templates/'.$wedding->id.'/kankotri.png');
        if (! is_file($source)) {
            $source = storage_path('app/live/kankotri.png');
        }

        $path = 'templates/'.$wedding->id.'/kankotri.png';
        if (is_file($source)) {
            Storage::disk('local')->put($path, File::get($source));
        }

        $absolute = Storage::disk('local')->path($path);
        $image = (new ImageManager(new Driver))->decodePath($absolute);

        InvitationTemplate::query()->updateOrCreate(
            ['wedding_id' => $wedding->id, 'name' => 'મંગલ પરિણય'],
            [
                'image_path' => $path,
                'image_width' => $image->width(),
                'image_height' => $image->height(),
                'text_x' => 143,
                'text_y' => 141,
                'text_width' => 546,
                'text_height' => 35,
                'font_family' => 'Noto Sans Gujarati',
                'font_size' => 22,
                'font_color' => '#3b2416',
                'text_align' => 'left',
                'is_active' => true,
                'created_by' => $owner->id,
                'updated_by' => $owner->id,
            ],
        );
    }

    private function syncFamilyGuests(Wedding $wedding, User $owner): void
    {
        $category = GuestCategory::query()->create([
            'wedding_id' => $wedding->id,
            'name' => 'પરિવાર',
        ]);

        $guests = [
            ['Tushar Dineshbhai Nayi', 'તુષારભાઈ દિનેશભાઈ નાયી તથા પરિવાર', '7096624945'],
            ['Vivek Arvindbhai Nayi', 'વિવેકભાઈ અરવિંદભાઈ નાયી', '6354749722'],
            ['Sonalben Arvindbhai Nayi', 'સોનલબેન અરવિંદભાઈ નાયી તથા પરિવાર', '8780804019'],
            ['Mittal Arvindbhai Nayi', 'મિત્તલબેન અરવિંદભાઈ નાયી', '8200296470'],
            ['Minesh Anilbhai Nayi', 'મિનેષભાઈ અનિલભાઈ નાયી તથા પરિવાર', '8758240385'],
            ['Gayatriben Dineshbhai Nayi', 'ગાયત્રીબેન દિનેશભાઈ નાયી તથા પરિવાર', null],
        ];

        foreach ($guests as [$name, $invitationName, $mobile]) {
            $normalized = PhoneNormalizer::normalize($mobile);
            Guest::query()->create([
                'wedding_id' => $wedding->id,
                'guest_category_id' => $category->id,
                'name' => $name,
                'invitation_name' => $invitationName,
                'mobile' => $normalized,
                'mobile_normalized' => $normalized,
                'family_group' => 'નાયી પરિવાર',
                'created_by' => $owner->id,
                'updated_by' => $owner->id,
            ]);
        }
    }
}
