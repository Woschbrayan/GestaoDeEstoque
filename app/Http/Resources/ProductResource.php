<?php

namespace App\Http\Resources;

use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Product */
class ProductResource extends JsonResource
{
    public static $wrap = null;

    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'sku' => $this->sku,
            'name' => $this->name,
            'category_id' => $this->category_id,
            'category' => $this->category?->name,
            'unit' => $this->unit,
            'cost_cents' => $this->cost_cents,
            'min_stock' => $this->min_stock,
            'stock' => $this->stock,
            'is_low' => $this->min_stock > 0 && $this->stock <= $this->min_stock,
            'archived' => $this->archived_at !== null,
        ];
    }
}
