<?php

namespace App\Http\Controllers;

use App\Enums\FamilyRole;
use App\Models\User;
use App\Services\ActivityLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Inertia\Inertia;
use Inertia\Response;

class FamilyMemberController extends Controller
{
    public function index(Request $request): Response
    {
        $family = $request->user()->currentFamily;
        $this->authorize('view', $family);

        $members = $family->members()->orderBy('name')->get()->map(fn (User $member) => [
            'id' => $member->id,
            'name' => $member->name,
            'email' => $member->email,
            'phone' => $member->phone,
            'role' => $member->pivot->role,
            'is_active' => (bool) $member->pivot->is_active && $member->is_active,
        ]);

        return Inertia::render('Family/Index', [
            'members' => $members,
            'roles' => array_column(FamilyRole::cases(), 'value'),
        ]);
    }

    public function store(Request $request, ActivityLogger $logger): RedirectResponse
    {
        $family = $request->user()->currentFamily;
        $this->authorize('manage', $family);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'phone' => ['nullable', 'string', 'max:20'],
            'password' => ['required', Password::defaults()],
            'role' => ['required', Rule::in(['admin', 'member', 'viewer'])],
        ]);

        $user = User::query()->create([
            'name' => $data['name'],
            'email' => $data['email'],
            'phone' => $data['phone'] ?? null,
            'password' => $data['password'],
            'locale' => $request->user()->locale,
            'is_active' => true,
            'current_family_id' => $family->id,
        ]);

        $family->members()->attach($user->id, [
            'role' => $data['role'],
            'is_active' => true,
            'invited_by' => $request->user()->id,
        ]);

        $logger->log($request->user(), 'member.created', $user);

        return back()->with('success', __('family.member_created'));
    }

    public function update(Request $request, User $member, ActivityLogger $logger): RedirectResponse
    {
        $family = $request->user()->currentFamily;
        $this->authorize('manage', $family);
        abort_unless($family->members()->where('users.id', $member->id)->exists(), 404);

        $data = $request->validate([
            'role' => ['required', Rule::in(['owner', 'admin', 'member', 'viewer'])],
            'is_active' => ['required', 'boolean'],
        ]);

        if ($member->id === $family->owner_user_id && $data['role'] !== 'owner') {
            return back()->with('error', __('family.owner_locked'));
        }

        $family->members()->updateExistingPivot($member->id, [
            'role' => $data['role'],
            'is_active' => $data['is_active'],
        ]);

        $member->update(['is_active' => $data['is_active']]);
        $logger->log($request->user(), 'member.updated', $member, $data);

        return back()->with('success', __('family.member_updated'));
    }
}
