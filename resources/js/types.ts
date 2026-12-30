export type Role = 'admin' | 'manager' | 'operator';
export type MovementType = 'receipt' | 'issue' | 'count';

export type SharedProps = {
    appName: string;
    user: { id: number; name: string; role: Role; managesCatalog: boolean } | null;
    status: string | null;
};

export type Category = { id: number; name: string };

export type Product = {
    id: number;
    sku: string;
    name: string;
    category_id: number | null;
    category: string | null;
    unit: string;
    cost_cents: number;
    min_stock: number;
    stock: number;
    is_low: boolean;
    archived: boolean;
};

export type Movement = {
    id: number;
    product?: Pick<Product, 'id' | 'sku' | 'name' | 'unit'>;
    user?: string;
    type: MovementType;
    quantity: number;
    balance_after: number;
    note: string | null;
    created_at: string;
};

export type Paginated<T> = {
    data: T[];
    links: { prev: string | null; next: string | null };
    meta: { current_page: number; last_page: number; total: number };
};
