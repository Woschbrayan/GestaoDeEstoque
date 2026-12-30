import { Link, router, usePage } from '@inertiajs/react';
import type { FormEvent } from 'react';

import { Empty, Field, PageHeader, Pagination, Scroll, Select, Stock } from '@/components/ui';
import { formatMoney, formatNumber } from '@/format';
import type { Category, Paginated, Product, SharedProps } from '@/types';

type Props = { products: Paginated<Product>; categories: Category[]; filters: { search?: string; category?: string; show?: string } };

export default function ProductsIndex({ products, categories, filters }: Props) {
    const { user } = usePage<SharedProps>().props;
    const search = (event: FormEvent<HTMLFormElement>) => {
        event.preventDefault();
        const entries = [...new FormData(event.currentTarget)].filter(([, value]) => value !== '');
        router.get('/products', Object.fromEntries(entries) as Record<string, string>);
    };

    return (
        <>
            <PageHeader title="Products">
                {user?.managesCatalog && (
                    <Link href="/products/create" className="btn">
                        New product
                    </Link>
                )}
            </PageHeader>
            <form onSubmit={search} key={JSON.stringify(filters)} className="mb-4 grid items-end gap-3 sm:grid-cols-[2fr_1fr_1fr_auto]">
                <Field label="Name or SKU" name="search" type="search" defaultValue={filters.search} />
                <Select label="Category" name="category" defaultValue={filters.category}>
                    <option value="">All</option>
                    {categories.map((category) => (
                        <option key={category.id} value={category.id}>
                            {category.name}
                        </option>
                    ))}
                </Select>
                <Select label="Show" name="show" defaultValue={filters.show}>
                    <option value="">Active</option>
                    <option value="low">Low stock</option>
                    <option value="archived">Archived</option>
                </Select>
                <button className="btn-plain">Search</button>
            </form>
            <div className="panel">
                {products.data.length === 0 ? (
                    <Empty>No products match this search.</Empty>
                ) : (
                    <Scroll label="Products">
                        <table className="table">
                            <thead>
                                <tr>
                                    <th scope="col">Product</th>
                                    <th scope="col" className="num">Stock</th>
                                    <th scope="col" className="num">Minimum</th>
                                    <th scope="col" className="num">Unit cost</th>
                                    <th scope="col">Category</th>
                                </tr>
                            </thead>
                            <tbody>
                                {products.data.map((product) => (
                                    <tr key={product.id}>
                                        <td className="min-w-44">
                                            <Link href={`/products/${product.id}`} className="link">
                                                {product.name}
                                            </Link>
                                            <span className="block text-muted">{product.sku}</span>
                                        </td>
                                        <td className="num"><Stock product={product} /></td>
                                        <td className="num">{formatNumber(product.min_stock)}</td>
                                        <td className="num">{formatMoney(product.cost_cents)}</td>
                                        <td>{product.category ?? 'None'}</td>
                                    </tr>
                                ))}
                            </tbody>
                        </table>
                    </Scroll>
                )}
            </div>
            <Pagination page={products} />
        </>
    );
}
