<?php

namespace App\Support;

use App\Enums\MovementType;
use App\Models\Product;
use App\Models\StockMovement;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/** Opening balance, movements and closing balance of each product in a period, both days included. */
class StockReport
{
    /** @return Collection<int, array{sku: string, name: string, unit: string, opening: int, received: int, issued: int, adjusted: int, closing: int}> */
    public static function between(CarbonImmutable $from, CarbonImmutable $to): Collection
    {
        [$start, $end] = [$from->startOfDay(), $to->addDay()->startOfDay()];
        $sum = fn (MovementType $type) => "sum(case when created_at >= ? and type = '{$type->value}' then quantity else 0 end)";

        $totals = StockMovement::query()
            ->where('created_at', '<', $end)
            ->groupBy('product_id')
            ->select('product_id')
            ->selectRaw('sum(case when created_at < ? then quantity else 0 end) as opening', [$start])
            ->selectRaw($sum(MovementType::Receipt).' as received', [$start])
            ->selectRaw($sum(MovementType::Issue).' as issued', [$start])
            ->selectRaw($sum(MovementType::Count).' as adjusted', [$start]);

        return DB::query()
            ->fromSub($totals, 't')
            ->join((new Product)->getTable().' as p', 'p.id', '=', 't.product_id')
            ->orderBy('p.name')
            ->get(['p.sku', 'p.name', 'p.unit', 't.opening', 't.received', 't.issued', 't.adjusted'])
            ->map(function ($row) {
                [$opening, $received, $issued, $adjusted] = [(int) $row->opening, (int) $row->received, (int) $row->issued, (int) $row->adjusted];

                return [
                    'sku' => $row->sku,
                    'name' => $row->name,
                    'unit' => $row->unit,
                    'opening' => $opening,
                    'received' => $received,
                    'issued' => -$issued,
                    'adjusted' => $adjusted,
                    'closing' => $opening + $received + $issued + $adjusted,
                ];
            });
    }
}
