<x-mail::message>
# Products at or below the minimum

<x-mail::table>
| Product | Stock | Minimum |
| :------ | ----: | ------: |
@foreach ($products as $product)
| {{ $product->sku }} · {{ str_replace('|', '/', $product->name) }} | {{ $product->stock }} {{ $product->unit }} | {{ $product->min_stock }} |
@endforeach
</x-mail::table>

<x-mail::button :url="route('products.index', ['show' => 'low'])">
View products
</x-mail::button>
</x-mail::message>
