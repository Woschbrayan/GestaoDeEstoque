import { Link, useForm } from '@inertiajs/react';
import type { FormEvent } from 'react';

import { Field, PageHeader, Select } from '@/components/ui';
import type { Category, Product } from '@/types';

export default function ProductForm({ product, categories }: { product: Product | null; categories: Category[] }) {
    const form = useForm({
        sku: product?.sku ?? '',
        name: product?.name ?? '',
        category_id: product?.category_id?.toString() ?? '',
        unit: product?.unit ?? 'un',
        cost: product ? (product.cost_cents / 100).toFixed(2) : '',
        min_stock: product?.min_stock.toString() ?? '0',
    });
    const bind = (field: keyof typeof form.data) => ({
        value: form.data[field],
        onChange: (event: { target: { value: string } }) => form.setData(field, event.target.value),
        error: form.errors[field],
    });
    const submit = (event: FormEvent) => {
        event.preventDefault();
        if (product) form.put(`/products/${product.id}`);
        else form.post('/products');
    };

    return (
        <>
            <PageHeader title={product ? `Edit ${product.name}` : 'New product'} />
            <form onSubmit={submit} className="panel grid max-w-2xl gap-4 p-4 sm:grid-cols-2 sm:p-6">
                <Field label="SKU" required maxLength={40} hint="Used by the API. Example: OFF-001" {...bind('sku')} />
                <Select label="Category" {...bind('category_id')}>
                    <option value="">None</option>
                    {categories.map((category) => (
                        <option key={category.id} value={category.id}>
                            {category.name}
                        </option>
                    ))}
                </Select>
                <div className="sm:col-span-2">
                    <Field label="Name" required maxLength={160} {...bind('name')} />
                </div>
                <Field label="Unit" required maxLength={10} hint="un, pack, roll..." {...bind('unit')} />
                <Field label="Unit cost (BRL)" type="number" min={0} step="0.01" required {...bind('cost')} />
                <Field label="Minimum stock" type="number" min={0} step={1} required hint="Zero turns the alert off" {...bind('min_stock')} />
                <div className="flex gap-2 sm:col-span-2">
                    <button className="btn" disabled={form.processing}>
                        {product ? 'Save product' : 'Create product'}
                    </button>
                    <Link href={product ? `/products/${product.id}` : '/products'} className="btn-plain">
                        Cancel
                    </Link>
                </div>
            </form>
        </>
    );
}
