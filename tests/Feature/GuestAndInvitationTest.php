<?php

use App\Models\Guest;
use App\Models\InvitationSendLog;
use App\Models\InvitationTemplate;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

test('duplicate guest phone numbers are rejected', function () {
    [$user, $family, $wedding] = weddingUser();

    $this->actingAs($user)->post('/guests', [
        'name' => 'Rahul Patel',
        'invitation_name' => 'શ્રી રાહુલભાઈ પટેલ તથા પરિવાર',
        'mobile' => '9898989898',
    ])->assertRedirect();

    $this->actingAs($user)->post('/guests', [
        'name' => 'Other',
        'mobile' => '98989 89898',
    ])->assertStatus(422);

    expect(Guest::query()->count())->toBe(1);
});

test('invitation template upload stores image dimensions', function () {
    Storage::fake('local');
    [$user] = weddingUser();

    $file = UploadedFile::fake()->image('card.png', 800, 1200);

    $this->actingAs($user)->post('/templates', [
        'name' => 'Main Card',
        'image' => $file,
    ])->assertRedirect();

    $template = InvitationTemplate::query()->first();
    expect($template)->not->toBeNull();
    expect($template->image_width)->toBe(800);
});

test('whatsapp open does not mark invitation as sent confirmed', function () {
    [$user, $family, $wedding] = weddingUser();
    $guest = Guest::factory()->create(['wedding_id' => $wedding->id, 'created_by' => $user->id]);

    $this->actingAs($user)->post('/share/prepare', [
        'guest_ids' => [$guest->id],
        'message' => 'You are invited',
    ])->assertRedirect();

    $log = InvitationSendLog::query()->first();
    expect($log->status)->toBe('prepared');

    $this->actingAs($user)->post("/share/{$log->id}/started")->assertRedirect();
    expect($log->fresh()->status)->toBe('share_started');

    $this->actingAs($user)->post("/share/{$log->id}/confirm")->assertRedirect();
    expect($log->fresh()->status)->toBe('sent_confirmed');
});
