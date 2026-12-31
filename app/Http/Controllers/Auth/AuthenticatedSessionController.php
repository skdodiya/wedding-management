<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Support\PhoneNormalizer;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class AuthenticatedSessionController extends Controller
{
    public function create(): Response
    {
        return Inertia::render('Auth/Login');
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'login' => ['required_without:email', 'nullable', 'string', 'max:255'],
            'email' => ['required_without:login', 'nullable', 'string', 'max:255'],
            'password' => ['required', 'string'],
        ]);

        $login = trim((string) ($data['login'] ?? $data['email'] ?? ''));
        $user = $this->findUser($login);

        if (! $user || ! Auth::attempt(['email' => $user->email, 'password' => $data['password']], $request->boolean('remember'))) {
            throw ValidationException::withMessages([
                'login' => __('auth.failed'),
                'email' => __('auth.failed'),
            ]);
        }

        $request->session()->regenerate();

        if (! $request->user()->is_active) {
            Auth::logout();
            throw ValidationException::withMessages([
                'login' => __('auth.inactive'),
                'email' => __('auth.inactive'),
            ]);
        }

        if ($request->user()->locale) {
            $request->session()->put('locale', $request->user()->locale);
        }

        return redirect()->intended(route('dashboard'));
    }

    public function destroy(Request $request): RedirectResponse
    {
        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }

    private function findUser(string $login): ?User
    {
        if ($login === '') {
            return null;
        }

        $user = User::query()->where('email', $login)->first();
        if ($user) {
            return $user;
        }

        $normalized = PhoneNormalizer::normalize($login);
        $digits = preg_replace('/\D+/', '', $login) ?? '';

        return User::query()
            ->where('phone', $login)
            ->orWhere('phone', $digits)
            ->orWhere('phone', $normalized)
            ->when($normalized && str_starts_with($normalized, '91') && strlen($normalized) === 12, function ($query) use ($normalized) {
                $query->orWhere('phone', substr($normalized, 2));
            })
            ->first();
    }
}
