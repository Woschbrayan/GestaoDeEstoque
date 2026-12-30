import { router, useForm } from '@inertiajs/react';
import { useState, type FormEvent } from 'react';

import { Empty, Field, PageHeader } from '@/components/ui';
import type { Category } from '@/types';

function CategoryForm({ category, onDone }: { category?: Category; onDone?: () => void }) {
    const form = useForm({ name: category?.name ?? '' });
    const submit = (event: FormEvent) => {
        event.preventDefault();
        const options = {
            preserveScroll: true,
            onSuccess: () => {
                form.reset();
                onDone?.();
            },
        };
        if (category) form.put(`/categories/${category.id}`, options);
        else form.post('/categories', options);
    };
    return (
        <form onSubmit={submit} className="flex flex-wrap items-end gap-2">
            <div className="min-w-48 flex-1">
                <Field label={category ? `New name for ${category.name}` : 'New category'} required maxLength={80} value={form.data.name} onChange={(e) => form.setData('name', e.target.value)} error={form.errors.name} />
            </div>
            <button className="btn" disabled={form.processing}>
                {category ? 'Save' : 'Add'}
            </button>
            {onDone && (
                <button type="button" className="btn-plain" onClick={onDone}>
                    Cancel
                </button>
            )}
        </form>
    );
}

export default function Categories({ categories }: { categories: (Category & { products_count: number })[] }) {
    const [editing, setEditing] = useState<number | null>(null);
    const remove = (category: Category) => {
        if (confirm(`Delete the category "${category.name}"?`)) router.delete(`/categories/${category.id}`, { preserveScroll: true });
    };

    return (
        <>
            <PageHeader title="Categories" />
            <div className="panel max-w-2xl divide-y divide-line">
                <div className="p-4">
                    <CategoryForm />
                </div>
                {categories.length === 0 && <Empty>No categories yet.</Empty>}
                {categories.map((category) => (
                    <div key={category.id} className="p-4">
                        {editing === category.id ? (
                            <CategoryForm category={category} onDone={() => setEditing(null)} />
                        ) : (
                            <div className="flex flex-wrap items-center justify-between gap-2">
                                <p>
                                    <span className="font-semibold">{category.name}</span>{' '}
                                    <span className="text-sm text-muted">
                                        {category.products_count} {category.products_count === 1 ? 'product' : 'products'}
                                    </span>
                                </p>
                                <div className="flex gap-2">
                                    <button type="button" className="btn-plain" aria-label={`Rename ${category.name}`} onClick={() => setEditing(category.id)}>
                                        Rename
                                    </button>
                                    <button type="button" className="btn-plain" aria-label={`Delete ${category.name}`} onClick={() => remove(category)}>
                                        Delete
                                    </button>
                                </div>
                            </div>
                        )}
                    </div>
                ))}
            </div>
        </>
    );
}
