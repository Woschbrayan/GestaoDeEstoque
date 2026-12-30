<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rules\Password;
use Inertia\Inertia;
use Inertia\Response;

class AccountController extends Controller
{
    public function show(Request $request): Response
    {
        return Inertia::render('Account', [
            'email' => $request->user()->email,
            'tokens' => $request->user()->tokens()->latest('id')->get()->map(fn ($token) => [
                'id' => $token->id,
                'name' => $token->name,
                'canWrite' => $token->can('stock:write'),
                'lastUsedAt' => $token->last_used_at?->toIso8601String(),
            ]),
            // Shown once: only its hash is stored.
            'newToken' => $request->session()->get('newToken'),
        ]);
    }

    public function password(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'current_password' => ['required', 'current_password'],
            'password' => ['required', 'string', 'confirmed', Password::defaults()],
        ]);
        // AuthenticateSession ends the other sessions when the password changes.
        $request->user()->update(['password' => $data['password']]);
        $request->user()->tokens()->delete();

        return back()->with('status', 'Password changed. API tokens were revoked.');
    }

    public function createToken(Request $request): RedirectResponse
    {
        $data = $request->validate(['name' => ['required', 'string', 'max:80'], 'can_write' => ['required', 'boolean']]);
        $token = $request->user()->createToken($data['name'], $data['can_write'] ? ['stock:read', 'stock:write'] : ['stock:read'], now()->addYear());

        return back()->with(['status' => 'Token created.', 'newToken' => $token->plainTextToken]);
    }

    public function revokeToken(Request $request, int $token): RedirectResponse
    {
        $request->user()->tokens()->findOrFail($token)->delete();

        return back()->with('status', 'Token revoked.');
    }
}
