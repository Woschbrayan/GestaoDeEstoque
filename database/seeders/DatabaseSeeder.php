<?php

namespace Database\Seeders;

use App\Actions\RecordMovement;
use App\Enums\MovementType;
use App\Enums\Role;
use App\Models\Category;
use App\Models\Product;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;

/** Made-up data for local use and demonstrations. */
class DatabaseSeeder extends Seeder
{
    private const PRODUCTS = [
        'Cleaning' => [['CLN-001', 'All-purpose cleaner 5 L', 'un', 1890, 10, 40], ['CLN-002', 'Microfiber cloth', 'un', 450, 50, 60], ['CLN-003', 'Trash bags 100 L', 'pack', 2990, 15, 22]],
        'Office' => [['OFF-001', 'A4 paper, 500 sheets', 'pack', 2650, 30, 90], ['OFF-002', 'Blue pen', 'un', 180, 100, 400], ['OFF-003', 'Stapler', 'un', 3490, 5, 12]],
        'Tools' => [['TLS-001', 'Cordless drill 18 V', 'un', 38900, 3, 8], ['TLS-002', 'Safety gloves, size L', 'pair', 1290, 40, 75], ['TLS-003', 'Measuring tape 5 m', 'un', 2190, 10, 25]],
        'Packaging' => [['PKG-001', 'Cardboard box 40 × 30 × 25', 'un', 390, 200, 650], ['PKG-002', 'Packing tape 48 mm', 'roll', 690, 60, 140], ['PKG-003', 'Bubble wrap 100 m', 'roll', 8900, 6, 14]],
    ];

    public function run(RecordMovement $record): void
    {
        if (User::exists()) {
            return;
        }

        [$admin, , $operator] = collect(Role::cases())->map(fn (Role $role) => User::create([
            'name' => 'Demo '.$role->value, 'email' => "{$role->value}@example.com", 'password' => 'password-123', 'role' => $role,
        ]))->all();

        $today = Carbon::now()->startOfDay();
        $products = collect(self::PRODUCTS)->flatMap(function (array $rows, string $name) {
            $category = Category::create(['name' => $name]);

            return array_map(fn (array $row) => [
                Product::create(['sku' => $row[0], 'name' => $row[1], 'unit' => $row[2], 'cost_cents' => $row[3], 'min_stock' => $row[4], 'category_id' => $category->id]),
                $row[5],
            ], $rows);
        });

        // Deterministic history, recorded through the same action the application uses.
        foreach (range(41, 1, 4) as $step => $daysAgo) {
            foreach ($products as $index => [$product, $initial]) {
                Carbon::setTestNow($today->copy()->subDays($daysAgo)->addHours(9)->addMinutes($index * 7));
                if ($step === 0) {
                    $record($admin, $product->id, MovementType::Receipt, $initial, 'Opening stock');
                } elseif (($index + $step) % 3 === 0) {
                    $record($operator, $product->id, MovementType::Issue, max(1, intdiv($initial, 5)), 'Weekly request');
                }
            }
        }
        Carbon::setTestNow();

        $record($admin, $products[0][0]->id, MovementType::Receipt, 30, 'Order 1042');
        $record($admin, $products[4][0]->id, MovementType::Count, $products[4][0]->refresh()->stock - 3, 'Shelf count');
    }
}
