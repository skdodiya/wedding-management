<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class ActivityController extends Controller
{
    public function __invoke(Request $request): Response
    {
        $wedding = $this->wedding();

        $activities = ActivityLog::query()
            ->with('user:id,name')
            ->where('family_id', $wedding->family_id)
            ->when($request->string('search')->toString(), function ($query, $search) {
                $query->where(function ($inner) use ($search) {
                    $inner->where('action', 'like', "%{$search}%")
                        ->orWhereHas('user', fn ($user) => $user->where('name', 'like', "%{$search}%"));
                });
            })
            ->latest()
            ->paginate(30)
            ->withQueryString();

        return Inertia::render('Activity/Index', [
            'activities' => $activities,
            'filters' => $request->only(['search']),
        ]);
    }
}
