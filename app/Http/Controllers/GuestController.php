<?php

namespace App\Http\Controllers;

use App\Models\Guest;
use App\Models\GuestCategory;
use App\Services\ActivityLogger;
use App\Support\PhoneNormalizer;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;
use League\Csv\Reader;

class GuestController extends Controller
{
    public function index(Request $request): Response
    {
        $this->authorize('viewAny', Guest::class);
        $wedding = $this->wedding();

        $guests = Guest::query()
            ->with('category:id,name')
            ->where('wedding_id', $wedding->id)
            ->when($request->string('search')->toString(), function ($query, $search) {
                $query->where(function ($inner) use ($search) {
                    $inner->where('name', 'like', "%{$search}%")
                        ->orWhere('invitation_name', 'like', "%{$search}%")
                        ->orWhere('mobile', 'like', "%{$search}%")
                        ->orWhere('family_group', 'like', "%{$search}%");
                });
            })
            ->when($request->integer('category'), fn ($query, $category) => $query->where('guest_category_id', $category))
            ->orderBy('name')
            ->paginate(20)
            ->withQueryString();

        return Inertia::render('Guests/Index', [
            'guests' => $guests,
            'categories' => GuestCategory::query()->where('wedding_id', $wedding->id)->orderBy('name')->get(),
            'filters' => $request->only(['search', 'category']),
        ]);
    }

    public function store(Request $request, ActivityLogger $logger): RedirectResponse
    {
        $this->authorize('create', Guest::class);
        $wedding = $this->wedding();
        $data = $this->validated($request, $wedding->id);
        $data['wedding_id'] = $wedding->id;
        $data['created_by'] = $request->user()->id;
        $data['updated_by'] = $request->user()->id;
        $guest = Guest::query()->create($data);
        $logger->log($request->user(), 'guest.created', $guest);

        return back()->with('success', __('guests.created'));
    }

    public function update(Request $request, Guest $guest, ActivityLogger $logger): RedirectResponse
    {
        $this->authorize('update', $guest);
        $data = $this->validated($request, $guest->wedding_id, $guest->id);
        $data['updated_by'] = $request->user()->id;
        $guest->update($data);
        $logger->log($request->user(), 'guest.updated', $guest);

        return back()->with('success', __('guests.updated'));
    }

    public function destroy(Request $request, Guest $guest, ActivityLogger $logger): RedirectResponse
    {
        $this->authorize('delete', $guest);
        $guest->delete();
        $logger->log($request->user(), 'guest.deleted', $guest);

        return back()->with('success', __('guests.deleted'));
    }

    public function import(Request $request, ActivityLogger $logger): RedirectResponse
    {
        $this->authorize('create', Guest::class);
        $wedding = $this->wedding();
        $request->validate([
            'file' => ['required', 'file', 'mimes:csv,txt,xlsx,xls', 'max:4096'],
        ]);

        $path = $request->file('file')->getRealPath();
        $extension = strtolower($request->file('file')->getClientOriginalExtension());
        $rows = [];

        if (in_array($extension, ['csv', 'txt'], true)) {
            $csv = Reader::createFromPath($path);
            $csv->setHeaderOffset(0);
            $rows = iterator_to_array($csv->getRecords());
        } else {
            $sheet = \Maatwebsite\Excel\Facades\Excel::toArray(null, $request->file('file'))[0] ?? [];
            $header = array_map(fn ($value) => strtolower(trim((string) $value)), array_shift($sheet) ?? []);
            foreach ($sheet as $line) {
                $rows[] = array_combine($header, $line);
            }
        }

        $created = 0;
        foreach ($rows as $row) {
            $name = trim((string) ($row['name'] ?? $row['Name'] ?? ''));
            if ($name === '') {
                continue;
            }
            $mobile = trim((string) ($row['mobile'] ?? $row['phone'] ?? $row['Mobile'] ?? ''));
            $normalized = PhoneNormalizer::normalize($mobile);
            if ($normalized && Guest::query()->where('wedding_id', $wedding->id)->where('mobile_normalized', $normalized)->exists()) {
                continue;
            }

            Guest::query()->create([
                'wedding_id' => $wedding->id,
                'name' => $name,
                'invitation_name' => trim((string) ($row['invitation_name'] ?? $row['invitation'] ?? $name)),
                'mobile' => $normalized,
                'mobile_normalized' => $normalized,
                'family_group' => $row['family_group'] ?? $row['group'] ?? null,
                'address' => $row['address'] ?? null,
                'created_by' => $request->user()->id,
                'updated_by' => $request->user()->id,
            ]);
            $created++;
        }

        $logger->log($request->user(), 'guest.imported', null, ['created' => $created]);

        return back()->with('success', __('guests.imported', ['count' => $created]));
    }

    public function importContacts(Request $request, ActivityLogger $logger): RedirectResponse
    {
        $this->authorize('create', Guest::class);
        $wedding = $this->wedding();
        $data = $request->validate([
            'contacts' => ['required', 'array', 'min:1'],
            'contacts.*.name' => ['required', 'string', 'max:255'],
            'contacts.*.mobile' => ['nullable', 'string', 'max:30'],
        ]);

        $created = 0;
        foreach ($data['contacts'] as $contact) {
            $normalized = PhoneNormalizer::normalize($contact['mobile'] ?? null);
            if ($normalized && Guest::query()->where('wedding_id', $wedding->id)->where('mobile_normalized', $normalized)->exists()) {
                continue;
            }
            Guest::query()->create([
                'wedding_id' => $wedding->id,
                'name' => $contact['name'],
                'invitation_name' => $contact['name'],
                'mobile' => $normalized,
                'mobile_normalized' => $normalized,
                'created_by' => $request->user()->id,
                'updated_by' => $request->user()->id,
            ]);
            $created++;
        }

        $logger->log($request->user(), 'guest.contacts_imported', null, ['created' => $created]);

        return back()->with('success', __('guests.imported', ['count' => $created]));
    }

    public function storeCategory(Request $request): RedirectResponse
    {
        $this->authorize('create', Guest::class);
        $data = $request->validate(['name' => ['required', 'string', 'max:100']]);
        GuestCategory::query()->firstOrCreate([
            'wedding_id' => $this->wedding()->id,
            'name' => $data['name'],
        ]);

        return back()->with('success', __('guests.category_created'));
    }

    private function validated(Request $request, int $weddingId, ?int $guestId = null): array
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'invitation_name' => ['nullable', 'string', 'max:255'],
            'mobile' => ['nullable', 'string', 'max:30'],
            'guest_category_id' => ['nullable', 'exists:guest_categories,id'],
            'family_group' => ['nullable', 'string', 'max:255'],
            'address' => ['nullable', 'string', 'max:255'],
            'notes' => ['nullable', 'string'],
        ]);

        $normalized = PhoneNormalizer::normalize($data['mobile'] ?? null);
        if ($normalized) {
            $exists = Guest::query()
                ->where('wedding_id', $weddingId)
                ->where('mobile_normalized', $normalized)
                ->when($guestId, fn ($query) => $query->where('id', '!=', $guestId))
                ->exists();
            abort_if($exists, 422, __('guests.duplicate_phone'));
        }

        $data['invitation_name'] = $data['invitation_name'] ?: $data['name'];
        $data['mobile'] = $normalized;
        $data['mobile_normalized'] = $normalized;

        return $data;
    }
}
