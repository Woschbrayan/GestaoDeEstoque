import { Head, Link } from '@inertiajs/react';
import { useId, type InputHTMLAttributes, type ReactNode, type SelectHTMLAttributes } from 'react';

import { formatDateTime, formatNumber, formatSigned, MOVEMENT_LABELS } from '@/format';
import type { Movement, Paginated, Product } from '@/types';

export const PageHeader = ({ title, children }: { title: string; children?: ReactNode }) => (
    <div className="mb-6 flex flex-wrap items-center justify-between gap-3">
        <Head title={title} />
        <h1 className="text-2xl font-bold">{title}</h1>
        <div className="flex flex-wrap gap-2">{children}</div>
    </div>
);

type FieldProps = { label: string; error?: string; hint?: string };

function useField({ error, hint }: FieldProps) {
    const id = useId();
    const describedBy = error || hint ? `${id}-help` : undefined;
    const help = (error || hint) && (
        <p id={describedBy} className={`mt-1 text-sm ${error ? 'text-low' : 'text-muted'}`}>
            {error || hint}
        </p>
    );
    return { control: { id, 'aria-invalid': error ? true : undefined, 'aria-describedby': describedBy }, help };
}

export function Field({ label, error, hint, ...props }: FieldProps & InputHTMLAttributes<HTMLInputElement>) {
    const { control, help } = useField({ label, error, hint });
    return (
        <div>
            <label htmlFor={control.id} className="mb-1 block text-sm font-semibold">
                {label}
            </label>
            <input {...control} className="input" {...props} />
            {help}
        </div>
    );
}

export function Select({ label, error, hint, children, ...props }: FieldProps & SelectHTMLAttributes<HTMLSelectElement>) {
    const { control, help } = useField({ label, error, hint });
    return (
        <div>
            <label htmlFor={control.id} className="mb-1 block text-sm font-semibold">
                {label}
            </label>
            <select {...control} className="input" {...props}>
                {children}
            </select>
            {help}
        </div>
    );
}

export const Panel = ({ title, children }: { title: string; children: ReactNode }) => (
    <section className="panel overflow-hidden">
        <h2 className="border-b border-line px-4 py-3 font-semibold">{title}</h2>
        {children}
    </section>
);

export const Scroll = ({ label, children }: { label: string; children: ReactNode }) => (
    <div className="overflow-x-auto" role="region" aria-label={label} tabIndex={0}>
        {children}
    </div>
);

export const Empty = ({ children }: { children: ReactNode }) => <p className="p-6 text-sm text-muted">{children}</p>;

export const Stock = ({ product }: { product: Product }) => (
    <span className={product.is_low ? 'font-semibold text-low' : undefined}>
        {formatNumber(product.stock)} {product.unit}
        {product.is_low && ' · low'}
    </span>
);

export function Pagination<T>({ page }: { page: Paginated<T> }) {
    if (page.meta.last_page === 1) return null;
    return (
        <nav aria-label="Pages" className="mt-4 flex items-center justify-between text-sm">
            {page.links.prev ? <Link className="btn-plain" href={page.links.prev}>Previous</Link> : <span />}
            <span className="text-muted">
                Page {page.meta.current_page} of {page.meta.last_page}
            </span>
            {page.links.next ? <Link className="btn-plain" href={page.links.next}>Next</Link> : <span />}
        </nav>
    );
}

export function MovementTable({ movements, withProduct = false }: { movements: Movement[]; withProduct?: boolean }) {
    if (!movements.length) return <Empty>No movements yet.</Empty>;
    return (
        <Scroll label="Movements">
            <table className="table">
                <thead>
                    <tr>
                        <th scope="col">Date</th>
                        {withProduct && <th scope="col">Product</th>}
                        <th scope="col">Type</th>
                        <th scope="col" className="num">Change</th>
                        <th scope="col" className="num">Balance</th>
                        <th scope="col">Person and note</th>
                    </tr>
                </thead>
                <tbody>
                    {movements.map((movement) => (
                        <tr key={movement.id}>
                            <td className="whitespace-nowrap">{formatDateTime(movement.created_at)}</td>
                            {withProduct && movement.product && (
                                <td className="min-w-44">
                                    <Link className="link" href={`/products/${movement.product.id}`}>
                                        {movement.product.name}
                                    </Link>
                                    <span className="block text-muted">{movement.product.sku}</span>
                                </td>
                            )}
                            <td>{MOVEMENT_LABELS[movement.type]}</td>
                            <td className="num font-semibold">{formatSigned(movement.quantity)}</td>
                            <td className="num">{formatNumber(movement.balance_after)}</td>
                            <td className="min-w-40">
                                {movement.user}
                                {movement.note && <span className="block text-muted">{movement.note}</span>}
                            </td>
                        </tr>
                    ))}
                </tbody>
            </table>
        </Scroll>
    );
}
