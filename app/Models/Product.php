<?php

namespace App\Models;

use Database\Factories\ProductFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** `stock` is not fillable: only RecordMovement changes it. */
#[Fillable(['sku', 'name', 'category_id', 'unit', 'cost_cents', 'min_stock'])]
class Product extends Model
{
    /** @use HasFactory<ProductFactory> */
    use HasFactory;

    protected $attributes = ['stock' => 0];

    protected function casts(): array
    {
        return ['cost_cents' => 'integer', 'min_stock' => 'integer', 'stock' => 'integer', 'archived_at' => 'datetime'];
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function movements(): HasMany
    {
        return $this->hasMany(StockMovement::class);
    }

    public function scopeActive(Builder $query): void
    {
        $query->whereNull('archived_at');
    }

    public function scopeLow(Builder $query): void
    {
        $query->active()->where('min_stock', '>', 0)->whereColumn('stock', '<=', 'min_stock');
    }

    public function scopeSearch(Builder $query, ?string $term): void
    {
        $term = trim((string) $term);
        if ($term !== '') {
            $like = '%'.preg_replace('/[!%_]/', '!$0', $term).'%';
            $query->where(fn (Builder $q) => $q
                ->whereRaw("name like ? escape '!'", [$like])
                ->orWhereRaw("sku like ? escape '!'", [$like]));
        }
    }
}
