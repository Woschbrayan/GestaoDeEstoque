<?php

namespace Tests\Feature;

use App\Models\User;
use Tests\TestCase;

class ApiTest extends TestCase
{
    private function signIn(array $abilities, ?User $user = null): static
    {
        return $this->withToken(($user ?? $this->user())->createToken('test', $abilities)->plainTextToken);
    }

    public function test_it_requires_a_token(): void
    {
        $this->getJson('/api/v1/products')->assertUnauthorized();
    }

    public function test_it_lists_and_shows_products(): void
    {
        $this->productWith(2, ['sku' => 'LOW', 'min_stock' => 5]);
        $this->productWith(9, ['sku' => 'FINE', 'min_stock' => 5]);
        $this->signIn(['stock:read']);

        $this->getJson('/api/v1/products')->assertOk()->assertJsonCount(2, 'data');
        $this->getJson('/api/v1/products?low=1')->assertJsonCount(1, 'data')->assertJsonPath('data.0.sku', 'LOW');
        $this->getJson('/api/v1/products/FINE')->assertOk()->assertJson(['stock' => 9, 'is_low' => false]);
        $this->getJson('/api/v1/products/NOPE')->assertNotFound();
        $this->getJson('/api/v1/products?per_page=1000')->assertUnprocessable();
    }

    public function test_retries_are_safe(): void
    {
        $product = $this->productWith(5, ['sku' => 'A']);
        $this->signIn(['stock:write'])->withHeader('Idempotency-Key', 'sale-77');
        $body = ['type' => 'issue', 'quantity' => 2];

        $id = $this->postJson('/api/v1/products/A/movements', $body)->assertCreated()->assertJson(['quantity' => -2, 'balance_after' => 3])->json('id');
        $this->postJson('/api/v1/products/A/movements', $body)->assertOk()->assertJsonPath('id', $id);
        $this->postJson('/api/v1/products/A/movements', [...$body, 'quantity' => 1])->assertUnprocessable();

        $this->assertSame(3, $product->refresh()->stock);
    }

    public function test_it_requires_a_key_and_the_write_permission(): void
    {
        $this->productWith(5, ['sku' => 'A']);
        $body = ['type' => 'issue', 'quantity' => 2];

        $this->signIn(['stock:write'])->postJson('/api/v1/products/A/movements', $body)->assertJsonValidationErrors('idempotency_key');
        $this->app['auth']->forgetGuards();
        $this->signIn(['stock:read'])->postJson('/api/v1/products/A/movements', $body)->assertForbidden();
    }
}
