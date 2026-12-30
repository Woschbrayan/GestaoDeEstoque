<?php

namespace Tests\Feature;

use App\Enums\MovementType;
use App\Enums\Role;
use App\Models\Product;
use App\Models\StockMovement;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use LogicException;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class StockTest extends TestCase
{
    public function test_each_type_changes_the_balance(): void
    {
        $product = $this->productWith(10);
        $this->record($product, MovementType::Issue, 4);
        $count = $this->record($product, MovementType::Count, 9);

        $this->assertSame([3, 9], [$count->quantity, $count->balance_after]);
        $this->assertSame(9, $product->refresh()->stock);
        $this->artisan('stock:verify')->assertSuccessful();
    }

    public function test_stock_never_goes_negative(): void
    {
        $product = $this->productWith(3);

        try {
            $this->record($product, MovementType::Issue, 4);
            $this->fail('The issue was accepted.');
        } catch (ValidationException $e) {
            $this->assertSame('Only 3 un in stock.', $e->errors()['quantity'][0]);
        }
        $this->assertSame(3, $product->refresh()->stock);
        $this->assertSame(1, StockMovement::count());
    }

    public function test_a_repeated_key_is_recorded_once(): void
    {
        $product = $this->productWith(10);
        $first = $this->record($product, MovementType::Issue, 2, 'order-1');
        $again = $this->record($product, MovementType::Issue, 2, 'order-1');

        $this->assertTrue($first->is($again));
        $this->assertSame(8, $product->refresh()->stock);

        $this->expectException(ValidationException::class);
        $this->record($product, MovementType::Issue, 3, 'order-1');
    }

    public function test_the_ledger_cannot_be_rewritten(): void
    {
        $this->productWith(5);
        $movement = StockMovement::first();

        foreach ([fn () => $movement->update(['quantity' => 1]), fn () => $movement->delete()] as $change) {
            try {
                $change();
                $this->fail('The movement was changed.');
            } catch (LogicException) {
                $this->assertSame(5, StockMovement::first()->quantity);
            }
        }
    }

    public function test_verify_finds_a_balance_changed_outside_the_ledger(): void
    {
        $this->productWith(5)->forceFill(['stock' => 7])->save();

        $this->artisan('stock:verify')->assertFailed();
    }

    public function test_an_operator_records_a_movement(): void
    {
        $product = $this->productWith(5);
        $body = ['type' => 'issue', 'quantity' => 2, 'key' => (string) Str::uuid()];
        $this->actingAs($this->user());

        $this->post("/products/{$product->id}/movements", $body)->assertSessionHasNoErrors();
        $this->post("/products/{$product->id}/movements", $body)->assertSessionHasNoErrors();

        $this->assertSame(3, $product->refresh()->stock);
    }

    #[DataProvider('invalidMovements')]
    public function test_invalid_movements_are_refused(array $body, string $field): void
    {
        $product = $this->productWith(5);

        $this->actingAs($this->user())
            ->post("/products/{$product->id}/movements", ['key' => (string) Str::uuid(), ...$body])
            ->assertSessionHasErrors($field);
        $this->assertSame(5, $product->refresh()->stock);
    }

    public static function invalidMovements(): array
    {
        return [
            'zero' => [['type' => 'issue', 'quantity' => 0], 'quantity'],
            'negative' => [['type' => 'receipt', 'quantity' => -5], 'quantity'],
            'fraction' => [['type' => 'receipt', 'quantity' => 1.5], 'quantity'],
            'more than in stock' => [['type' => 'issue', 'quantity' => 6], 'quantity'],
            'too large' => [['type' => 'receipt', 'quantity' => 2_000_000_000], 'quantity'],
            'count without a reason' => [['type' => 'count', 'quantity' => 1], 'note'],
            'unknown type' => [['type' => 'theft', 'quantity' => 1], 'type'],
            'no key' => [['type' => 'receipt', 'quantity' => 1, 'key' => null], 'key'],
        ];
    }

    public function test_a_product_with_stock_cannot_be_archived(): void
    {
        $product = $this->productWith(1);
        $this->actingAs($this->user(Role::Manager));

        $this->put("/products/{$product->id}/archive")->assertSessionHasErrors('archive');
        $this->record($product, MovementType::Issue, 1);
        $this->put("/products/{$product->id}/archive")->assertSessionHasNoErrors();

        $this->assertNotNull($product->refresh()->archived_at);
        $this->expectException(ValidationException::class);
        $this->record($product, MovementType::Receipt, 1);
    }

    public function test_low_stock_ignores_archived_products_and_those_without_a_minimum(): void
    {
        $this->productWith(5, ['sku' => 'AT', 'min_stock' => 5]);
        $this->productWith(6, ['sku' => 'ABOVE', 'min_stock' => 5]);
        $this->productWith(0, ['sku' => 'NONE']);
        $this->productWith(0, ['sku' => 'OLD', 'min_stock' => 5])->forceFill(['archived_at' => now()])->save();

        $this->assertSame(['AT'], Product::low()->pluck('sku')->all());
    }
}
