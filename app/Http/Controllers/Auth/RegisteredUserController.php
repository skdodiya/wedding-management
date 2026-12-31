<?php

namespace App\Http\Controllers\Auth;

use App\Enums\FamilyRole;
use App\Http\Controllers\Controller;
use App\Models\Family;
use App\Models\User;
use App\Models\Wedding;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rules\Password;
use Inertia\Inertia;
use Inertia\Response;

class RegisteredUserController extends Controller
{
    public function create(): Response|RedirectResponse
    {
        if (Family::query()->exists()) {
            return redirect()->route('login')->with('error', __('auth.registration_closed'));
        }

        return Inertia::render('Auth/Register');
    }

    public function store(Request $request): RedirectResponse
    {
        if (Family::query()->exists()) {
            return redirect()->route('login')->with('error', __('auth.registration_closed'));
        }

        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'phone' => ['nullable', 'string', 'max:20'],
            'password' => ['required', 'confirmed', Password::defaults()],
            'family_name' => ['required', 'string', 'max:255'],
            'bride_name' => ['required', 'string', 'max:255'],
            'groom_name' => ['required', 'string', 'max:255'],
        ]);

        $user = DB::transaction(function () use ($data) {
            $user = User::query()->create([
                'name' => $data['name'],
                'email' => $data['email'],
                'phone' => $data['phone'] ?? null,
                'password' => $data['password'],
                'locale' => 'en',
                'is_active' => true,
            ]);

            $family = Family::query()->create([
                'name' => $data['family_name'],
                'owner_user_id' => $user->id,
            ]);

            $family->members()->attach($user->id, [
                'role' => FamilyRole::Owner->value,
                'is_active' => true,
            ]);

            $user->forceFill(['current_family_id' => $family->id])->save();

            Wedding::query()->create([
                'family_id' => $family->id,
                'bride_name' => $data['bride_name'],
                'groom_name' => $data['groom_name'],
                'created_by' => $user->id,
                'updated_by' => $user->id,
            ]);

            return $user;
        });

        Auth::login($user);

        return redirect()->route('dashboard');
    }
}
