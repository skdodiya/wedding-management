<?php

namespace App\Http\Controllers;

use App\Models\InvitationTemplate;
use App\Services\ActivityLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use Inertia\Response;
use Intervention\Image\ImageManager;
use Intervention\Image\Drivers\Gd\Driver;

class InvitationTemplateController extends Controller
{
    public function index(): Response
    {
        $this->authorize('viewAny', InvitationTemplate::class);
        $wedding = $this->wedding();

        return Inertia::render('Invitations/Templates', [
            'templates' => InvitationTemplate::query()->where('wedding_id', $wedding->id)->latest()->get(),
        ]);
    }

    public function store(Request $request, ActivityLogger $logger): RedirectResponse
    {
        $this->authorize('create', InvitationTemplate::class);
        $wedding = $this->wedding();
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'image' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:'.config('wedding.max_upload_kb')],
        ]);

        $path = $request->file('image')->store('templates/'.$wedding->id, 'local');
        $absolute = Storage::disk('local')->path($path);
        $manager = new ImageManager(new Driver());
        $image = $manager->decodePath($absolute);

        $template = InvitationTemplate::query()->create([
            'wedding_id' => $wedding->id,
            'name' => $data['name'],
            'image_path' => $path,
            'image_width' => $image->width(),
            'image_height' => $image->height(),
            'text_x' => (int) round($image->width() * 0.1),
            'text_y' => (int) round($image->height() * 0.18),
            'text_width' => (int) round($image->width() * 0.8),
            'text_height' => 140,
            'created_by' => $request->user()->id,
            'updated_by' => $request->user()->id,
        ]);

        $logger->log($request->user(), 'template.created', $template);

        return redirect()->route('templates.edit', $template)->with('success', __('invitations.template_created'));
    }

    public function edit(InvitationTemplate $template): Response
    {
        $this->authorize('view', $template);

        return Inertia::render('Invitations/TemplateEdit', [
            'template' => $template,
        ]);
    }

    public function update(Request $request, InvitationTemplate $template, ActivityLogger $logger): RedirectResponse
    {
        $this->authorize('update', $template);
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'text_x' => ['required', 'integer', 'min:0'],
            'text_y' => ['required', 'integer', 'min:0'],
            'text_width' => ['required', 'integer', 'min:20'],
            'text_height' => ['required', 'integer', 'min:20'],
            'font_family' => ['required', 'string', 'max:100'],
            'font_size' => ['required', 'integer', 'min:12', 'max:160'],
            'font_color' => ['required', 'string', 'max:20'],
            'text_align' => ['required', 'in:left,center,right'],
            'is_active' => ['required', 'boolean'],
        ]);
        $data['updated_by'] = $request->user()->id;
        $template->update($data);
        $logger->log($request->user(), 'template.updated', $template);

        return back()->with('success', __('invitations.template_updated'));
    }

    public function destroy(Request $request, InvitationTemplate $template, ActivityLogger $logger): RedirectResponse
    {
        $this->authorize('delete', $template);
        $template->delete();
        $logger->log($request->user(), 'template.deleted', $template);

        return redirect()->route('templates.index')->with('success', __('invitations.template_deleted'));
    }

    public function image(InvitationTemplate $template)
    {
        $this->authorize('view', $template);
        abort_unless(Storage::disk('local')->exists($template->image_path), 404);

        return Storage::disk('local')->response($template->image_path);
    }
}
