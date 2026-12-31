<?php

namespace App\Http\Middleware;

use Illuminate\Http\Request;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    protected $rootView = 'app';

    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    public function share(Request $request): array
    {
        $user = $request->user();
        $family = $user?->currentFamily;
        $membership = $user?->membership($family);
        $wedding = $family?->wedding;

        return [
            ...parent::share($request),
            'appName' => config('app.name'),
            'locale' => app()->getLocale(),
            'translations' => [
                'en' => json_decode(file_get_contents(lang_path('en.json')), true) ?: [],
                'gu' => json_decode(file_get_contents(lang_path('gu.json')), true) ?: [],
            ],
            'auth' => [
                'user' => $user ? [
                    'id' => $user->id,
                    'name' => $user->name,
                    'email' => $user->email,
                    'phone' => $user->phone,
                    'locale' => $user->locale,
                    'role' => $membership?->role,
                    'is_active' => (bool) $user->is_active,
                ] : null,
                'family' => $family ? [
                    'id' => $family->id,
                    'name' => $family->name,
                ] : null,
                'wedding' => $wedding ? [
                    'id' => $wedding->id,
                    'bride_name' => $wedding->bride_name,
                    'groom_name' => $wedding->groom_name,
                    'wedding_date' => optional($wedding->wedding_date)?->toDateString(),
                ] : null,
                'permissions' => [
                    'write' => $user?->roleInFamily()?->canWrite() ?? false,
                    'delete' => $user?->roleInFamily()?->canDelete() ?? false,
                    'manage_family' => $user?->roleInFamily()?->canManageFamily() ?? false,
                    'view' => (bool) $user?->isActiveMember(),
                ],
            ],
            'flash' => [
                'success' => $request->session()->get('success'),
                'error' => $request->session()->get('error'),
            ],
        ];
    }
}
