<?php

use App\Models\Guest;
use App\Models\InvitationSendLog;
use App\Models\InvitationTemplate;
use Illuminate\Support\Facades\File;

test('invitations contact can be added without an invitation name', function () {
    [$user] = weddingUser();

    $this->actingAs($user)->post('/invitations/contacts', [
        'name' => 'Rahul Patel',
        'mobile' => '9898989898',
    ])->assertRedirect();

    $guest = Guest::query()->first();
    expect($guest)->not->toBeNull();
    expect($guest->name)->toBe('Rahul Patel');
    expect($guest->invitation_name)->toBe('');
});

test('share page lists only guests with an invitation name', function () {
    [$user, $family, $wedding] = weddingUser();
    $user->update(['locale' => 'gu']);
    $wedding->update([
        'groom_name' => 'વિવેક',
        'bride_name' => 'ઉન્નતિ',
    ]);
    Guest::factory()->create([
        'wedding_id' => $wedding->id,
        'name' => 'Named Guest',
        'invitation_name' => 'શ્રી રાહુલભાઈ',
        'created_by' => $user->id,
    ]);
    Guest::factory()->create([
        'wedding_id' => $wedding->id,
        'name' => 'Unnamed Guest',
        'invitation_name' => '',
        'created_by' => $user->id,
    ]);

    $this->actingAs($user)
        ->get('/share')
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('Invitations/Share')
            ->has('pendingGuests', 1)
            ->where('pendingGuests.0.name', 'Named Guest')
            ->has('sentGuests', 0)
            ->where('defaultMessage', 'વિવેક અને ઉન્નતિ ના લગ્નમાં આવવા માટે ભાવભર્યું આમંત્રણ.'));
});

test('saving an invitation name puts the guest on the share list', function () {
    [$user, $family, $wedding] = weddingUser();
    $guest = Guest::factory()->create([
        'wedding_id' => $wedding->id,
        'invitation_name' => '',
        'created_by' => $user->id,
    ]);

    $this->actingAs($user)->put("/invitations/guests/{$guest->id}/name", [
        'invitation_name' => 'શ્રી રાહુલભાઈ પટેલ',
    ])->assertRedirect();

    expect($guest->fresh()->invitation_name)->toBe('શ્રી રાહુલભાઈ પટેલ');

    $this->actingAs($user)
        ->get('/share')
        ->assertInertia(fn ($page) => $page->has('pendingGuests', 1));
});

test('runtime card requires an invitation name', function () {
    [$user, $family, $wedding] = weddingUser();
    $guest = Guest::factory()->create([
        'wedding_id' => $wedding->id,
        'invitation_name' => '',
        'created_by' => $user->id,
    ]);

    $this->actingAs($user)->get("/guests/{$guest->id}/card")->assertStatus(422);
});

test('runtime card is rendered without saving an invitation record', function () {
    $chrome = config('wedding.chrome_path');
    $edge = config('wedding.edge_path');
    if (! is_file($chrome) && ! is_file($edge)) {
        $this->markTestSkipped('Chrome or Edge is required for Gujarati invitation rendering.');
    }

    [$user, $family, $wedding] = weddingUser();
    $dir = storage_path('app/private/templates/'.$wedding->id);
    File::ensureDirectoryExists($dir);
    $image = imagecreatetruecolor(800, 1200);
    imagepng($image, $dir.'/card.png');
    imagedestroy($image);

    InvitationTemplate::factory()->create([
        'wedding_id' => $wedding->id,
        'image_path' => 'templates/'.$wedding->id.'/card.png',
    ]);

    $guest = Guest::factory()->create([
        'wedding_id' => $wedding->id,
        'invitation_name' => 'શ્રી રાહુલભાઈ પટેલ તથા પરિવાર',
        'created_by' => $user->id,
    ]);

    $this->actingAs($user)
        ->get("/guests/{$guest->id}/card")
        ->assertOk()
        ->assertHeader('content-type', 'image/png');

    expect($guest->invitations()->count())->toBe(0);
});

test('opening whatsapp moves the guest to the sent list', function () {
    [$user, $family, $wedding] = weddingUser();
    $guest = Guest::factory()->create([
        'wedding_id' => $wedding->id,
        'invitation_name' => 'શ્રી રાહુલભાઈ',
        'created_by' => $user->id,
    ]);

    $this->actingAs($user)->post("/share/guests/{$guest->id}/sent", [
        'message' => 'You are invited',
    ])->assertRedirect();

    expect(InvitationSendLog::query()->where('guest_id', $guest->id)->value('status'))->toBe('sent_confirmed');

    $this->actingAs($user)
        ->get('/share')
        ->assertInertia(fn ($page) => $page
            ->has('pendingGuests', 0)
            ->has('sentGuests', 1));
});

test('viewer cannot add an invitation contact', function () {
    [$user] = weddingUser([], 'viewer');

    $this->actingAs($user)->post('/invitations/contacts', [
        'name' => 'Rahul Patel',
        'mobile' => '9898989898',
    ])->assertForbidden();
});
