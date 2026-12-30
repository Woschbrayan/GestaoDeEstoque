<?php

namespace Tests\Feature;

use App\Enums\MovementType;
use App\Enums\Role;
use App\Mail\LowStock;
use App\Models\Category;
use App\Models\Product;
use App\Support\StockReport;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Mail;
use Inertia\Testing\AssertableInertia;
use Tests\TestCase;

class CatalogTest extends TestCase
{
    private const PRODUCT = ['sku' => 'off-1', 'name' => 'Paper', 'category_id' => null, 'unit' => 'pack', 'cost' => '19.99', 'min_stock' => 5];

    public function test_a_manager_creates_and_edits_products(): void
    {
        $this->actingAs($this->user(Role::Manager));
        $this->post('/products', [...self::PRODUCT, 'stock' => 99])->assertRedirect();
        $product = Product::sole();
        $this->assertSame(['OFF-1', 1999, 0], [$product->sku, $product->cost_cents, $product->stock]);

        $this->put("/products/{$product->id}", [...self::PRODUCT, 'name' => 'A4 paper'])->assertSessionHasNoErrors();
        $this->assertSame('A4 paper', $product->refresh()->name);

        $this->post('/products', self::PRODUCT)->assertSessionHasErrors('sku');
        $this->post('/products', [...self::PRODUCT, 'sku' => 'a b', 'cost' => '-1'])->assertSessionHasErrors(['sku', 'cost']);
    }

    public function test_an_operator_only_reads_the_catalog(): void
    {
        $product = $this->productWith(1);
        $this->actingAs($this->user());

        $this->get('/products')->assertOk();
        $this->get("/products/{$product->id}")->assertOk();
        foreach (['/products/create', "/products/{$product->id}/edit", '/categories', '/reports', '/reports/valuation.csv', '/users'] as $url) {
            $this->get($url)->assertForbidden();
        }
        $this->post('/products', self::PRODUCT)->assertForbidden();
        $this->put("/products/{$product->id}/archive")->assertForbidden();
    }

    public function test_search_treats_wildcards_as_text(): void
    {
        $this->productWith(0, ['sku' => 'A-1', 'name' => 'Solution 100%']);
        $this->productWith(0, ['sku' => 'B_2', 'name' => 'Solution 1000']);
        $this->actingAs($this->user());

        foreach (['100%' => 1, 'b_2' => 1, 'solution' => 2, 'x!' => 0] as $term => $count) {
            $this->get('/products?search='.urlencode((string) $term))
                ->assertInertia(fn (AssertableInertia $page) => $page->has('products.data', $count));
        }
    }

    public function test_a_category_in_use_cannot_be_deleted(): void
    {
        $category = Category::create(['name' => 'Office']);
        $product = $this->productWith(0, ['category_id' => $category->id]);
        $this->actingAs($this->user(Role::Manager));

        $this->delete("/categories/{$category->id}")->assertSessionHasErrors('category');
        $product->update(['category_id' => null]);
        $this->delete("/categories/{$category->id}")->assertSessionHasNoErrors();
        $this->assertModelMissing($category);
    }

    public function test_the_report_separates_the_period_from_the_opening_balance(): void
    {
        $product = Product::factory()->create(['sku' => 'A']);
        foreach ([['2026-01-31 23:59:59', MovementType::Receipt, 10], ['2026-02-01 00:00:00', MovementType::Receipt, 5], ['2026-02-28 23:59:59', MovementType::Issue, 4], ['2026-02-15 12:00:00', MovementType::Count, 9], ['2026-03-01 00:00:00', MovementType::Issue, 1]] as [$date, $type, $amount]) {
            $this->travelTo($date);
            $this->record($product, $type, $amount);
        }

        $row = StockReport::between(CarbonImmutable::parse('2026-02-01'), CarbonImmutable::parse('2026-02-28'))->sole();

        $this->assertSame([10, 5, 4, -2, 9], [$row['opening'], $row['received'], $row['issued'], $row['adjusted'], $row['closing']]);
    }

    public function test_exports_neutralize_formulas(): void
    {
        $this->productWith(2, ['sku' => 'A', 'name' => '=1+1', 'cost_cents' => 1050]);

        $csv = $this->actingAs($this->user(Role::Manager))->get('/reports/valuation.csv')->assertOk()->streamedContent();

        $this->assertStringContainsString("A,'=1+1,,2,un,10.50,21.00", $csv);
    }

    public function test_the_alert_reaches_active_managers_only(): void
    {
        Mail::fake();
        $this->artisan('stock:alert')->assertSuccessful();
        Mail::assertNothingOutgoing();

        $manager = $this->user(Role::Manager);
        $this->user(Role::Manager, ['active' => false]);
        $this->productWith(1, ['name' => 'Tape', 'min_stock' => 5]);
        $this->artisan('stock:alert')->assertSuccessful();

        Mail::assertSent(LowStock::class, 1);
        Mail::assertSent(LowStock::class, function (LowStock $mail) use ($manager) {
            $mail->assertSeeInHtml('Tape');

            return $mail->hasTo($manager->email);
        });
    }

    public function test_pages_open(): void
    {
        $this->seed();
        $this->actingAs($this->user(Role::Admin));

        $this->get('/')->assertInertia(fn (AssertableInertia $page) => $page
            ->component('Dashboard')->has('low.0.sku')->has('recent', 8)->has('recent.0.product.name'));
        $this->get('/products/1')->assertInertia(fn (AssertableInertia $page) => $page
            ->has('product.sku')->has('movements.data.0.user')->has('movements.meta.last_page'));
        foreach (['/products', '/products?show=low', '/products/create', '/products/1', '/products/1/edit', '/movements?type=count', '/categories', '/reports', '/users', '/account'] as $url) {
            $this->get($url)->assertOk();
        }
        $this->get('/reports?from=2026-02-02&to=2026-02-01')->assertSessionHasErrors('to');
        $this->get('/nothing')->assertNotFound();
        $this->artisan('stock:verify')->assertSuccessful();
    }
}
