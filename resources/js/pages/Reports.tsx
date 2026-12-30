import { router } from '@inertiajs/react';
import type { FormEvent } from 'react';

import { Empty, Field, PageHeader, Panel, Scroll } from '@/components/ui';
import { formatNumber, formatSigned } from '@/format';

type Row = { sku: string; name: string; unit: string; opening: number; received: number; issued: number; adjusted: number; closing: number };

export default function Reports({ rows, from, to }: { rows: Row[]; from: string; to: string }) {
    const submit = (event: FormEvent<HTMLFormElement>) => {
        event.preventDefault();
        router.get('/reports', Object.fromEntries(new FormData(event.currentTarget)) as Record<string, string>, { preserveState: true });
    };

    return (
        <>
            <PageHeader title="Reports">
                <a href="/reports/valuation.csv" className="btn-plain" download>
                    Stock value (CSV)
                </a>
                <a href={`/reports/movements.csv?from=${from}&to=${to}`} className="btn-plain" download>
                    This period (CSV)
                </a>
            </PageHeader>
            <form onSubmit={submit} className="mb-4 flex flex-wrap items-end gap-3">
                <Field label="From" name="from" type="date" required defaultValue={from} />
                <Field label="To" name="to" type="date" required defaultValue={to} />
                <button className="btn-plain">Update</button>
            </form>
            <Panel title="Movements by product">
                {rows.length === 0 ? (
                    <Empty>No movements up to this date.</Empty>
                ) : (
                    <Scroll label="Movements by product">
                        <table className="table">
                            <thead>
                                <tr>
                                    <th scope="col">Product</th>
                                    {['Opening', 'Received', 'Issued', 'Adjusted', 'Closing'].map((label) => (
                                        <th key={label} scope="col" className="num">
                                            {label}
                                        </th>
                                    ))}
                                </tr>
                            </thead>
                            <tbody>
                                {rows.map((row) => (
                                    <tr key={row.sku}>
                                        <td className="min-w-44">
                                            {row.name}
                                            <span className="block text-muted">{row.sku}</span>
                                        </td>
                                        <td className="num">{formatNumber(row.opening)}</td>
                                        <td className="num">{formatNumber(row.received)}</td>
                                        <td className="num">{formatNumber(row.issued)}</td>
                                        <td className="num">{formatSigned(row.adjusted)}</td>
                                        <td className="num font-semibold">
                                            {formatNumber(row.closing)} {row.unit}
                                        </td>
                                    </tr>
                                ))}
                            </tbody>
                        </table>
                    </Scroll>
                )}
            </Panel>
        </>
    );
}
