<?php

namespace App\Http\Controllers;

use App\Enums\InvitationSendStatus;
use App\Models\Guest;
use App\Models\Invitation;
use App\Models\InvitationSendLog;
use App\Models\InvitationTemplate;
use App\Services\ActivityLogger;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class InvitationShareController extends Controller
{
    public function index(): Response
    {
        $this->authorize('viewAny', Guest::class);
        $wedding = $this->wedding();

        $sentGuestIds = InvitationSendLog::query()
            ->where('wedding_id', $wedding->id)
            ->whereIn('status', [
                InvitationSendStatus::ShareStarted->value,
                InvitationSendStatus::SentConfirmed->value,
            ])
            ->pluck('guest_id')
            ->unique()
            ->all();

        $guests = Guest::query()
            ->where('wedding_id', $wedding->id)
            ->whereNotNull('invitation_name')
            ->where('invitation_name', '!=', '')
            ->orderBy('name')
            ->get(['id', 'name', 'invitation_name', 'mobile', 'mobile_normalized']);

        return Inertia::render('Invitations/Share', [
            'pendingGuests' => $guests->whereNotIn('id', $sentGuestIds)->values(),
            'sentGuests' => $guests->whereIn('id', $sentGuestIds)->values(),
            'hasTemplate' => InvitationTemplate::query()
                ->where('wedding_id', $wedding->id)
                ->where('is_active', true)
                ->exists(),
            'defaultMessage' => __('invitations.default_message', [
                'bride' => $wedding->bride_name,
                'groom' => $wedding->groom_name,
            ]),
        ]);
    }

    public function prepare(Request $request, ActivityLogger $logger): RedirectResponse
    {
        $this->authorize('create', Guest::class);
        $wedding = $this->wedding();
        $data = $request->validate([
            'guest_ids' => ['required', 'array', 'min:1'],
            'guest_ids.*' => ['integer'],
            'message' => ['required', 'string', 'max:1000'],
        ]);

        foreach ($data['guest_ids'] as $guestId) {
            $guest = Guest::query()->where('wedding_id', $wedding->id)->findOrFail($guestId);
            $invitation = Invitation::query()
                ->where('guest_id', $guest->id)
                ->where('generation_status', 'generated')
                ->latest()
                ->first();

            InvitationSendLog::query()->create([
                'wedding_id' => $wedding->id,
                'guest_id' => $guest->id,
                'invitation_id' => $invitation?->id,
                'channel' => 'whatsapp_personal',
                'status' => InvitationSendStatus::Prepared->value,
                'message' => $data['message'],
                'started_by' => $request->user()->id,
            ]);
        }

        $logger->log($request->user(), 'invitation.prepared', null, ['count' => count($data['guest_ids'])]);

        return back()->with('success', __('invitations.prepared'));
    }

    public function startGuest(Request $request, Guest $guest): JsonResponse
    {
        $this->authorize('create', Guest::class);
        abort_unless($guest->wedding_id === $this->wedding()->id, 404);

        $data = $request->validate([
            'message' => ['required', 'string', 'max:1000'],
        ]);

        $invitation = Invitation::query()
            ->where('guest_id', $guest->id)
            ->where('generation_status', 'generated')
            ->latest()
            ->first();

        $log = InvitationSendLog::query()->create([
            'wedding_id' => $guest->wedding_id,
            'guest_id' => $guest->id,
            'invitation_id' => $invitation?->id,
            'channel' => 'whatsapp_personal',
            'status' => InvitationSendStatus::Prepared->value,
            'message' => $data['message'],
            'started_by' => $request->user()->id,
        ]);

        return response()->json([
            'id' => $log->id,
            'status' => $log->status,
        ]);
    }

    public function markGuestSent(Request $request, Guest $guest, ActivityLogger $logger): RedirectResponse|JsonResponse
    {
        $this->authorize('create', Guest::class);
        abort_unless($guest->wedding_id === $this->wedding()->id, 404);
        abort_if(trim((string) $guest->invitation_name) === '', 422, __('invitations.name_required'));

        $log = InvitationSendLog::query()->create([
            'wedding_id' => $guest->wedding_id,
            'guest_id' => $guest->id,
            'channel' => 'whatsapp_personal',
            'status' => InvitationSendStatus::SentConfirmed->value,
            'message' => $request->string('message')->toString(),
            'started_by' => $request->user()->id,
            'confirmed_by' => $request->user()->id,
            'confirmed_at' => now(),
        ]);

        $logger->log($request->user(), 'invitation.sent_confirmed', $log);

        if ($request->expectsJson()) {
            return response()->json(['saved' => true]);
        }

        return back()->with('success', __('invitations.sent_confirmed'));
    }

    public function markStarted(Request $request, InvitationSendLog $log): RedirectResponse
    {
        $this->authorize('create', Guest::class);
        abort_unless($log->wedding_id === $this->wedding()->id, 404);

        $log->update([
            'status' => InvitationSendStatus::ShareStarted->value,
            'share_url' => $request->string('share_url')->toString() ?: $log->share_url,
        ]);

        return back()->with('success', __('invitations.share_started'));
    }

    public function confirm(Request $request, InvitationSendLog $log, ActivityLogger $logger): RedirectResponse
    {
        $this->authorize('create', Guest::class);
        abort_unless($log->wedding_id === $this->wedding()->id, 404);

        $log->update([
            'status' => InvitationSendStatus::SentConfirmed->value,
            'confirmed_by' => $request->user()->id,
            'confirmed_at' => now(),
        ]);
        $logger->log($request->user(), 'invitation.sent_confirmed', $log);

        return back()->with('success', __('invitations.sent_confirmed'));
    }

    public function cancel(Request $request, InvitationSendLog $log): RedirectResponse
    {
        $this->authorize('create', Guest::class);
        abort_unless($log->wedding_id === $this->wedding()->id, 404);
        $log->update(['status' => InvitationSendStatus::Cancelled->value]);

        return back()->with('success', __('invitations.cancelled'));
    }

    public function fail(Request $request, InvitationSendLog $log): RedirectResponse
    {
        $this->authorize('create', Guest::class);
        abort_unless($log->wedding_id === $this->wedding()->id, 404);
        $log->update([
            'status' => InvitationSendStatus::Failed->value,
            'notes' => $request->string('notes')->toString(),
        ]);

        return back()->with('success', __('invitations.failed'));
    }
}
