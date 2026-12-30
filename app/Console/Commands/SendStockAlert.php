<?php

namespace App\Console\Commands;

use App\Enums\Role;
use App\Mail\LowStock;
use App\Models\Product;
use App\Models\User;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Mail;

#[Signature('stock:alert')]
#[Description('Emails administrators and managers the products at or below their minimum stock')]
class SendStockAlert extends Command
{
    public function handle(): int
    {
        $products = Product::low()->orderBy('name')->get();
        if ($products->isEmpty()) {
            $this->info('No product is low.');

            return self::SUCCESS;
        }

        $users = User::where('active', true)->whereIn('role', [Role::Admin, Role::Manager])->get();
        $users->each(fn (User $user) => Mail::to($user)->send(new LowStock($products)));
        $this->info("{$products->count()} low products sent to {$users->count()} people.");

        return self::SUCCESS;
    }
}
