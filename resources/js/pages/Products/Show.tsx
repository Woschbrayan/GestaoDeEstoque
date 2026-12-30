import { Link, router, useForm, usePage } from '@inertiajs/react';
import type { FormEvent } from 'react';

import { Field, MovementTable, PageHeader, Pagination, Panel, Select, Stock } from '@/components/ui';
import { formatMoney, formatNumber } from '@/format';
import type { Movement, MovementType, Paginated, Product, SharedProps } from '@/types';

const QUANTITY_LABELS: Record<MovementType, string> = { receipt: 'Quantity received', issue: 'Quantity issued', count: 'Quantity found' };

function MovementForm({ product }: { product: Product }) {
    const form = useForm({ type: 'receipt' as MovementType, quantity: '', note: '', key: crypto.randomUUID() });
    const { type, quantity } = form.data;
    const amount = quantity === '' ? null : Number(quantity);
    const balance = amount === null ? null : { receipt: product.stock + amount, issue: product.stock - amount, count: amount }[type];

    const submit = (event: FormEvent) => {
        event.preventDefault();
        form.post(`/products/${product.id}/movements`, {
            preserveScroll: true,
            onSuccess: () => form.setData({ type, quantity: '', note: '', key: crypto.randomUUID() }),
        });
    };

    return (
        <form onSubmit={submit} className="space-y-4 p-4">
            <Select label="Type" value={type} onChange={(e) => form.setData('type', e.target.value as MovementType)} error={form.errors.type}>
                <option value="receipt">Receipt: goods came in</option>
                <option value="issue">Issue: goods went out</option>
                <option value="count">Count: correct the balance</option>
            </Select>
            <Field
                label={QUANTITY_LABELS[type]}
                type="number"
                min={type === 'count' ? 0 : 1}
                step={1}
                required
                value={quantity}
                onChange={(e) => form.setData('quantity', e.target.value)}
                error={form.errors.quantity}
                hint={balance === null ? undefined : balance < 0 ? `Only ${formatNumber(product.stock)} ${product.unit} in stock.` : `New balance: ${formatNumber(balance)} ${product.unit}`}
            />
            <Field label={type === 'count' ? 'Reason' : 'Note (optional)'} maxLength={255} required={type === 'count'} value={form.data.note} onChange={(e) => form.setData('note', e.target.value)} error={form.errors.note ?? form.errors.key} />
            <button className="btn w-full" disabled={form.processing}>
                Record movement
            </button>
        </form>
    );
}

export default function ProductShow({ product, movements }: { product: Product; movements: Paginated<Movement> }) {
    const { user } = usePage<SharedProps>().props;
    const details: [string, React.ReactNode][] = [
        ['In stock', <Stock key="stock" product={product} />],
        ['Minimum', `${formatNumber(product.min_stock)} ${product.unit}`],
        ['Unit cost', formatMoney(product.cost_cents)],
        ['Stock value', formatMoney(product.stock * product.cost_cents)],
        ['SKU', product.sku],
        ['Category', product.category ?? 'None'],
    ];

    return (
        <>
            <PageHeader title={product.name}>
                {user?.managesCatalog && (
                    <>
                        <Link href={`/products/${product.id}/edit`} className="btn-plain">
                            Edit
                        </Link>
                        <button type="button" className="btn-plain" onClick={() => router.put(`/products/${product.id}/archive`)}>
                            {product.archived ? 'Restore' : 'Archive'}
                        </button>
                    </>
                )}
            </PageHeader>
            <dl className="panel mb-6 grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-6">
                {details.map(([label, value]) => (
                    <div key={label} className="p-4">
                        <dt className="text-sm text-muted">{label}</dt>
                        <dd className="mt-1 font-semibold">{value}</dd>
                    </div>
                ))}
            </dl>
            <div className="grid items-start gap-6 lg:grid-cols-[300px_1fr]">
                <Panel title="New movement">{product.archived ? <p className="p-4 text-sm text-muted">Restore this product to record movements.</p> : <MovementForm product={product} />}</Panel>
                <div className="min-w-0">
                    <Panel title="History">
                        <MovementTable movements={movements.data} />
                    </Panel>
                    <Pagination page={movements} />
                </div>
            </div>
        </>
    );
}
