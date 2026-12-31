<?php

namespace App\Http\Controllers;

use App\Jobs\GenerateInvitationJob;
use App\Models\Guest;
use App\Models\Invitation;
use App\Models\InvitationTemplate;
use App\Services\ActivityLogger;
use App\Services\InvitationRenderer;
use App\Support\PhoneNormalizer;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class InvitationController extends Controller
{
    public function index(Request $request): Response
    {
        $this->authorize('viewAny', Guest::class);
        $wedding = $this->wedding();

        $guests = Guest::query()
            ->where('wedding_id', $wedding->id)
            ->when($request->string('search')->toString(), fn ($query, $search) => $query->where('name', 'like', "%{$search}%"))
            ->orderBy('name')
            ->paginate(30)
            ->withQueryString();

        return Inertia::render('Invitations/Index', [
            'guests' => $guests,
            'hasTemplate' => $this->activeTemplate($wedding->id) !== null,
            'filters' => $request->only(['search']),
        ]);
    }

    public function storeContact(Request $request, ActivityLogger $logger): RedirectResponse
    {
        $this->authorize('create', Guest::class);
        $wedding = $this->wedding();
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'mobile' => ['nullable', 'string', 'max:30'],
        ]);

        $normalized = PhoneNormalizer::normalize($data['mobile'] ?? null);
        if ($normalized) {
            $exists = Guest::query()
                ->where('wedding_id', $wedding->id)
                ->where('mobile_normalized', $normalized)
                ->exists();
            abort_if($exists, 422, __('guests.duplicate_phone'));
        }

        $guest = Guest::query()->create([
            'wedding_id' => $wedding->id,
            'name' => $data['name'],
            'invitation_name' => '',
            'mobile' => $normalized,
            'mobile_normalized' => $normalized,
            'created_by' => $request->user()->id,
            'updated_by' => $request->user()->id,
        ]);

        $logger->log($request->user(), 'guest.created', $guest);

        return back()->with('success', __('guests.created'));
    }

    public function updateName(Request $request, Guest $guest, ActivityLogger $logger): RedirectResponse|JsonResponse
    {
        $this->authorize('update', $guest);
        abort_unless($guest->wedding_id === $this->wedding()->id, 404);

        $data = $request->validate([
            'invitation_name' => ['required', 'string', 'max:255'],
        ]);

        $guest->update([
            'invitation_name' => $data['invitation_name'],
            'updated_by' => $request->user()->id,
        ]);

        $logger->log($request->user(), 'guest.updated', $guest);

        if ($request->expectsJson()) {
            return response()->json(['saved' => true]);
        }

        return back()->with('success', __('invitations.name_saved'));
    }

    public function card(Guest $guest, InvitationRenderer $renderer): BinaryFileResponse
    {
        $this->authorize('view', $guest);
        abort_unless($guest->wedding_id === $this->wedding()->id, 404);

        $name = trim((string) $guest->invitation_name);
        abort_if($name === '', 422, __('invitations.name_required'));

        $template = $this->activeTemplate($guest->wedding_id);
        abort_unless($template, 422, __('invitations.need_template'));

        set_time_limit(120);

        $path = storage_path('app/tmp/runtime/'.Str::uuid().'.png');
        $renderer->render($template, $name, $path);

        return response()->file($path, [
            'Content-Type' => 'image/png',
            'Cache-Control' => 'no-store, private',
        ])->deleteFileAfterSend(true);
    }

    public function generate(Request $request, ActivityLogger $logger): RedirectResponse
    {
        $this->authorize('create', Guest::class);
        $wedding = $this->wedding();
        $data = $request->validate([
            'template_id' => ['required', 'exists:invitation_templates,id'],
            'guest_ids' => ['required', 'array', 'min:1'],
            'guest_ids.*' => ['integer', 'exists:guests,id'],
            'invitation_names' => ['nullable', 'array'],
        ]);

        $template = InvitationTemplate::query()->where('wedding_id', $wedding->id)->findOrFail($data['template_id']);

        foreach ($data['guest_ids'] as $guestId) {
            $guest = Guest::query()->where('wedding_id', $wedding->id)->findOrFail($guestId);
            $name = $data['invitation_names'][$guestId] ?? $guest->invitation_name;
            if (! empty($data['invitation_names'][$guestId])) {
                $guest->update(['invitation_name' => $name, 'updated_by' => $request->user()->id]);
            }
            GenerateInvitationJob::dispatch($guest->id, $template->id, $request->user()->id, $name);
        }

        $logger->log($request->user(), 'invitation.generate_requested', $template, ['count' => count($data['guest_ids'])]);

        return back()->with('success', __('invitations.generation_started'));
    }

    public function download(Invitation $invitation)
    {
        $this->authorize('view', $invitation->guest);
        abort_unless($invitation->image_path && Storage::disk('local')->exists($invitation->image_path), 404);

        return Storage::disk('local')->download($invitation->image_path, 'invitation-'.$invitation->guest_id.'.png');
    }

    public function preview(Invitation $invitation)
    {
        $this->authorize('view', $invitation->guest);
        abort_unless($invitation->image_path && Storage::disk('local')->exists($invitation->image_path), 404);

        return Storage::disk('local')->response($invitation->image_path);
    }

    private function activeTemplate(int $weddingId): ?InvitationTemplate
    {
        return InvitationTemplate::query()
            ->where('wedding_id', $weddingId)
            ->where('is_active', true)
            ->latest()
            ->first();
    }
}
