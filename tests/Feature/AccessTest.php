<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Models\User;
use Tests\TestCase;

class AccessTest extends TestCase
{
    public function test_guests_sign_in_and_out(): void
    {
        $user = $this->user();
        $this->get('/products')->assertRedirect('/login');

        $this->post('/login', ['email' => $user->email, 'password' => 'wrong'])->assertSessionHasErrors('email');
        $this->post('/login', ['email' => $user->email, 'password' => 'password-123'])->assertRedirect('/products');
        $this->post('/logout')->assertRedirect('/login');
        $this->assertGuest();
    }

    public function test_repeated_failures_block_the_sign_in(): void
    {
        $user = $this->user();
        foreach (range(1, 5) as $ignored) {
            $this->post('/login', ['email' => $user->email, 'password' => 'wrong']);
        }

        $this->post('/login', ['email' => $user->email, 'password' => 'password-123'])->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_an_inactive_user_is_locked_out(): void
    {
        $user = $this->user();
        $token = $user->createToken('erp', ['stock:read'])->plainTextToken;
        $this->actingAs($user)->get('/')->assertOk();

        $user->update(['active' => false]);

        $this->get('/')->assertRedirect('/login');
        $this->assertGuest();
        $this->post('/login', ['email' => $user->email, 'password' => 'password-123'])->assertSessionHasErrors('email');
        $this->withToken($token)->getJson('/api/v1/products')->assertForbidden();
    }

    public function test_an_administrator_manages_users(): void
    {
        $this->actingAs($this->user(Role::Admin));
        $data = ['name' => 'Ana', 'email' => 'ana@example.com', 'role' => 'operator', 'password' => 'long-password'];
        $this->post('/users', [...$data, 'password' => 'short'])->assertSessionHasErrors('password');
        $this->post('/users', $data)->assertSessionHasNoErrors();

        $ana = User::firstWhere('email', 'ana@example.com');
        $ana->createToken('erp');
        $this->put("/users/{$ana->id}", [...$data, 'password' => null, 'role' => 'manager', 'active' => false])->assertSessionHasNoErrors();

        $this->assertSame([Role::Manager, false], [$ana->refresh()->role, $ana->active]);
        $this->assertSame(0, $ana->tokens()->count());
    }

    public function test_the_last_administrator_stays(): void
    {
        $admin = $this->user(Role::Admin);
        $this->user(Role::Admin, ['active' => false]);
        $data = ['name' => $admin->name, 'email' => $admin->email, 'role' => 'admin', 'active' => true];

        $this->actingAs($admin)->put("/users/{$admin->id}", [...$data, 'role' => 'operator'])->assertSessionHasErrors('role');
        $this->put("/users/{$admin->id}", [...$data, 'active' => false])->assertSessionHasErrors('role');
        $this->put("/users/{$admin->id}", $data)->assertSessionHasNoErrors();
    }

    public function test_changing_the_password_revokes_tokens(): void
    {
        $user = $this->user();
        $user->createToken('erp');
        $new = ['password' => 'another-password', 'password_confirmation' => 'another-password'];
        $this->actingAs($user);

        $this->put('/account/password', ['current_password' => 'wrong', ...$new])->assertSessionHasErrors('current_password');
        $this->put('/account/password', ['current_password' => 'password-123', ...$new])->assertSessionHasNoErrors();

        $this->get('/account')->assertOk();
        $this->assertSame(0, $user->tokens()->count());
    }

    public function test_people_revoke_only_their_own_tokens(): void
    {
        $token = $this->user()->createToken('erp')->accessToken;

        $this->actingAs($this->user())->delete("/account/tokens/{$token->id}")->assertNotFound();
        $this->assertModelExists($token);
    }

    public function test_the_command_creates_and_promotes_administrators(): void
    {
        $this->artisan('app:create-admin new@example.com')->expectsQuestion('Password', 'long-password')->assertSuccessful();
        $this->artisan('app:create-admin other@example.com')->expectsQuestion('Password', 'short')->assertFailed();
        $user = $this->user();
        $this->artisan("app:create-admin {$user->email}")->assertSuccessful();

        $this->assertSame(2, User::where('role', Role::Admin)->count());
    }
}
