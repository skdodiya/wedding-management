<?php

namespace App\Jobs;

use App\Models\Guest;
use App\Models\Invitation;
use App\Models\InvitationGeneration;
use App\Models\InvitationTemplate;
use App\Models\User;
use App\Services\InvitationRenderer;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Str;

class GenerateInvitationJob implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public int $guestId,
        public int $templateId,
        public int $userId,
        public ?string $invitationName = null,
    ) {}

    public function handle(InvitationRenderer $renderer): void
    {
        $guest = Guest::query()->findOrFail($this->guestId);
        $template = InvitationTemplate::query()->findOrFail($this->templateId);
        $user = User::query()->find($this->userId);
        $name = $this->invitationName ?: $guest->invitation_name ?: $guest->name;

        $invitation = Invitation::query()->firstOrCreate(
            [
                'guest_id' => $guest->id,
                'invitation_template_id' => $template->id,
            ],
            [
                'wedding_id' => $guest->wedding_id,
                'invitation_name' => $name,
                'generation_status' => 'processing',
                'generated_by' => $user?->id,
            ]
        );

        $invitation->update([
            'invitation_name' => $name,
            'generation_status' => 'processing',
            'generation_error' => null,
        ]);

        $relative = 'invitations/'.$guest->wedding_id.'/'.$guest->id.'-'.Str::uuid().'.png';
        $absolute = storage_path('app/private/'.$relative);

        try {
            $renderer->render($template, $name, $absolute);
            $invitation->update([
                'image_path' => $relative,
                'generation_status' => 'generated',
                'generated_at' => now(),
                'generated_by' => $user?->id,
            ]);
            InvitationGeneration::query()->create([
                'invitation_id' => $invitation->id,
                'invitation_name' => $name,
                'image_path' => $relative,
                'generated_by' => $user?->id,
            ]);
        } catch (\Throwable $e) {
            $invitation->update([
                'generation_status' => 'failed',
                'generation_error' => $e->getMessage(),
            ]);
            throw $e;
        }
    }
}
