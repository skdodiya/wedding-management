<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureActiveFamilyMember
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (! $user || ! $user->is_active) {
            abort(403, __('auth.inactive'));
        }

        if (! $user->current_family_id || ! $user->isActiveMember()) {
            abort(403, __('auth.inactive_member'));
        }

        return $next($request);
    }
}
