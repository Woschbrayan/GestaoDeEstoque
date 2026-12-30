<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ProductRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        $this->merge(['sku' => mb_strtoupper(trim((string) $this->input('sku')))]);
    }

    public function rules(): array
    {
        return [
            'sku' => ['required', 'string', 'max:40', 'regex:/^[A-Z0-9][A-Z0-9._-]*$/', Rule::unique('products')->ignore($this->route('product'))],
            'name' => ['required', 'string', 'max:160'],
            'category_id' => ['nullable', 'integer', 'exists:categories,id'],
            'unit' => ['required', 'string', 'max:10'],
            'cost' => ['required', 'decimal:0,2', 'min:0', 'max:9999999'],
            'min_stock' => ['required', 'integer', 'min:0', 'max:1000000000'],
        ];
    }

    public function messages(): array
    {
        return ['sku.regex' => 'Use letters, numbers, dots, hyphens and underscores.'];
    }

    public function attributes(): array
    {
        return ['sku' => 'SKU', 'category_id' => 'category', 'min_stock' => 'minimum stock'];
    }

    /** @return array<string, mixed> */
    public function product(): array
    {
        $data = $this->safe()->except('cost');

        return [...$data, 'cost_cents' => (int) round((float) $this->validated('cost') * 100)];
    }
}
