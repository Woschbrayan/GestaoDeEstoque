<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('categories', function (Blueprint $table) {
            $table->id();
            $table->string('name', 80)->unique();
            $table->timestamps();
        });

        Schema::create('products', function (Blueprint $table) {
            $table->id();
            $table->string('sku', 40)->unique();
            $table->string('name', 160)->index();
            $table->foreignId('category_id')->nullable()->constrained()->restrictOnDelete();
            $table->string('unit', 10)->default('un');
            $table->unsignedBigInteger('cost_cents')->default(0);
            $table->unsignedInteger('min_stock')->default(0);
            // Copy of the last movement's balance_after, so lists do not add up the ledger.
            $table->unsignedInteger('stock')->default(0);
            $table->timestamp('archived_at')->nullable()->index();
            $table->timestamps();
        });

        Schema::create('stock_movements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_id')->constrained()->restrictOnDelete();
            $table->foreignId('user_id')->constrained()->restrictOnDelete();
            $table->string('type', 20);
            $table->integer('quantity');
            $table->unsignedInteger('balance_after');
            $table->string('note', 255)->nullable();
            $table->string('idempotency_key', 80)->nullable();
            $table->timestamp('created_at')->index();

            $table->index(['product_id', 'id']);
            $table->unique(['user_id', 'idempotency_key']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('stock_movements');
        Schema::dropIfExists('products');
        Schema::dropIfExists('categories');
    }
};
