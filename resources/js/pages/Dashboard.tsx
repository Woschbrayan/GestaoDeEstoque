import { Link } from '@inertiajs/react';

import { Empty, MovementTable, PageHeader, Panel } from '@/components/ui';
import { formatMoney, formatNumber } from '@/format';
import type { Movement, Product } from '@/types';

type Props = {
    totals: { products: number; low: number; valueCents: number; movementsToday: number };
    low: Product[];
    recent: Movement[];
};

export default function Dashboard({ totals, low, recent }: Props) {
    const cards = [
        ['Products', formatNumber(totals.products)],
        ['At or below minimum', formatNumber(totals.low)],
        ['Stock value at cost', formatMoney(totals.valueCents)],
        ['Movements today', formatNumber(totals.movementsToday)],
    ];

    return (
        <>
            <PageHeader title="Overview" />
            <dl className="panel mb-6 grid grid-cols-2 lg:grid-cols-4">
                {cards.map(([label, value]) => (
                    <div key={label} className="p-4">
                        <dt className="text-sm text-muted">{label}</dt>
                        <dd className="mt-1 text-xl font-bold tabular-nums sm:text-2xl">{value}</dd>
                    </div>
                ))}
            </dl>
            <div className="grid items-start gap-6 xl:grid-cols-[250px_1fr]">
                <Panel title="Restock first">
                    {low.length === 0 && <Empty>Every product is above its minimum.</Empty>}
                    <ul className="divide-y divide-line">
                        {low.map((product) => (
                            <li key={product.id} className="px-4 py-3 text-sm">
                                <Link href={`/products/${product.id}`} className="link">
                                    {product.name}
                                </Link>
                                <div className="mt-2 h-2 rounded-full bg-line" aria-hidden="true">
                                    <div className="h-2 rounded-full bg-low" style={{ width: `${(product.stock / product.min_stock) * 100}%` }} />
                                </div>
                                <p className="mt-1 text-muted">
                                    {formatNumber(product.stock)} of {formatNumber(product.min_stock)} {product.unit}
                                </p>
                            </li>
                        ))}
                    </ul>
                </Panel>
                <Panel title="Latest movements">
                    <MovementTable movements={recent} withProduct />
                </Panel>
            </div>
        </>
    );
}
