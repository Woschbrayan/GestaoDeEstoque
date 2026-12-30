<?php

namespace App\Console\Commands;

use App\Models\Product;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('stock:verify')]
#[Description('Checks that every product\'s stock equals the sum of its movements')]
class VerifyStock extends Command
{
    public function handle(): int
    {
        $wrong = Product::withSum('movements', 'quantity')->lazyById()
            ->filter(fn (Product $product) => $product->stock !== (int) $product->movements_sum_quantity)
            ->map(fn (Product $product) => [$product->sku, $product->stock, (int) $product->movements_sum_quantity])
            ->values()->all();

        if ($wrong) {
            $this->table(['SKU', 'Stock', 'Ledger'], $wrong);

            return self::FAILURE;
        }
        $this->info('Every balance matches the ledger.');

        return self::SUCCESS;
    }
}
