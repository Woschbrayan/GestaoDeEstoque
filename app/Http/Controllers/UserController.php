<?php

namespace App\Http\Controllers;

use App\Enums\Role;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class UserController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('Users', ['users' => User::orderBy('name')->get(['id', 'name', 'email', 'role', 'active'])]);
    }

    public function store(Request $request): RedirectResponse
    {
        User::create([
            ...$this->profile($request),
            ...$request->validate(['password' => ['required', 'string', Password::defaults()]]),
        ]);

        return back()->with('status', 'User created.');
    }

    public function update(Request $request, User $user): RedirectResponse
    {
        $data = [
            ...$this->profile($request, $user),
            ...$request->validate(['active' => ['required', 'boolean']]),
            ...array_filter($request->validate(['password' => ['nullable', 'string', Password::defaults()]])),
        ];

        DB::transaction(function () use ($user, $data) {
            // Locks every administrator, so two of them cannot remove each other at the same time.
            User::where('role', Role::Admin)->lockForUpdate()->get(['id']);
            if ($user->refresh()->isLastAdmin() && ($data['role'] !== Role::Admin->value || ! $data['active'])) {
                throw ValidationException::withMessages(['role' => 'At least one active administrator is required.']);
            }
            $user->update($data);
            if (! $user->active || isset($data['password'])) {
                $user->tokens()->delete();
            }
        });

        return back()->with('status', 'User saved.');
    }

    private function profile(Request $request, ?User $user = null): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:190', Rule::unique('users')->ignore($user)],
            'role' => ['required', Rule::enum(Role::class)],
        ]);
    }
}
