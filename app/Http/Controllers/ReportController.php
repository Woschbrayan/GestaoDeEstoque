<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Support\Csv;
use App\Support\StockReport;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportController extends Controller
{
    public function index(Request $request): Response
    {
        [$from, $to] = $this->period($request);

        return Inertia::render('Reports', [
            'rows' => StockReport::between($from, $to),
            'from' => $from->toDateString(),
            'to' => $to->toDateString(),
        ]);
    }

    public function movements(Request $request): StreamedResponse
    {
        [$from, $to] = $this->period($request);

        return Csv::download(
            "stock-{$from->toDateString()}-{$to->toDateString()}.csv",
            ['SKU', 'Product', 'Unit', 'Opening', 'Received', 'Issued', 'Adjusted', 'Closing'],
            StockReport::between($from, $to)->map(fn (array $row) => array_values($row)),
        );
    }

    public function valuation(): StreamedResponse
    {
        $rows = Product::active()->with('category')->orderBy('name')->orderBy('id')->lazy()->map(fn (Product $product) => [
            $product->sku,
            $product->name,
            $product->category?->name,
            $product->stock,
            $product->unit,
            number_format($product->cost_cents / 100, 2, '.', ''),
            number_format($product->stock * $product->cost_cents / 100, 2, '.', ''),
        ]);

        return Csv::download('stock-value.csv', ['SKU', 'Product', 'Category', 'Stock', 'Unit', 'Unit cost', 'Value'], $rows);
    }

    /** @return array{CarbonImmutable, CarbonImmutable} */
    private function period(Request $request): array
    {
        $data = $request->validate(['from' => ['nullable', 'date_format:Y-m-d'], 'to' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:from']]);
        $to = CarbonImmutable::parse($data['to'] ?? now()->toDateString());

        return [CarbonImmutable::parse($data['from'] ?? $to->startOfMonth()->toDateString()), $to];
    }
}
