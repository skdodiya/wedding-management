<?php

namespace App\Http\Controllers;

use App\Services\ActivityLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use Inertia\Response;

class WeddingController extends Controller
{
    public function edit(): Response
    {
        $wedding = $this->wedding();
        $this->authorize('view', $wedding);

        return Inertia::render('Wedding/Edit', [
            'wedding' => $wedding,
        ]);
    }

    public function update(Request $request, ActivityLogger $logger): RedirectResponse
    {
        $wedding = $this->wedding();
        $this->authorize('update', $wedding);

        $data = $request->validate([
            'bride_name' => ['required', 'string', 'max:255'],
            'groom_name' => ['required', 'string', 'max:255'],
            'wedding_date' => ['nullable', 'date'],
            'venue' => ['nullable', 'string', 'max:255'],
            'address' => ['nullable', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'contact_details' => ['nullable', 'string', 'max:255'],
            'image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:'.config('wedding.max_upload_kb')],
        ]);

        if ($request->hasFile('image')) {
            $data['image_path'] = $request->file('image')->store('weddings/'.$wedding->id, 'local');
        }

        unset($data['image']);
        $data['updated_by'] = $request->user()->id;
        $wedding->update($data);
        $logger->log($request->user(), 'wedding.updated', $wedding);

        return back()->with('success', __('wedding.updated'));
    }

    public function image()
    {
        $wedding = $this->wedding();
        $this->authorize('view', $wedding);
        abort_unless($wedding->image_path && Storage::disk('local')->exists($wedding->image_path), 404);

        return Storage::disk('local')->response($wedding->image_path);
    }
}
