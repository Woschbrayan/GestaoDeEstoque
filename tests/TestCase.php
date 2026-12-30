<?php

namespace Tests;

use App\Actions\RecordMovement;
use App\Enums\MovementType;
use App\Enums\Role;
use App\Models\Product;
use App\Models\StockMovement;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
    }

    protected function user(Role $role = Role::Operator, array $attributes = []): User
    {
        return User::factory()->role($role)->create($attributes)->refresh();
    }

    protected function record(Product $product, MovementType $type, int $amount, ?string $key = null, ?User $user = null): StockMovement
    {
        return app(RecordMovement::class)($user ?? User::first() ?? $this->user(), $product->id, $type, $amount, null, $key);
    }

    protected function productWith(int $stock, array $attributes = []): Product
    {
        $product = Product::factory()->create($attributes);
        if ($stock > 0) {
            $this->record($product, MovementType::Receipt, $stock);
        }

        return $product->refresh();
    }
}
