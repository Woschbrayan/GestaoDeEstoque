import { router } from '@inertiajs/react';

import { MovementTable, PageHeader, Pagination, Select } from '@/components/ui';
import { MOVEMENT_LABELS } from '@/format';
import type { Movement, Paginated } from '@/types';

export default function Movements({ movements, type }: { movements: Paginated<Movement>; type: string }) {
    return (
        <>
            <PageHeader title="Movements" />
            <div className="mb-4 max-w-48">
                <Select label="Type" value={type} onChange={(e) => router.get('/movements', e.target.value ? { type: e.target.value } : {}, { preserveState: true })}>
                    <option value="">All</option>
                    {Object.entries(MOVEMENT_LABELS).map(([value, label]) => (
                        <option key={value} value={value}>
                            {label}
                        </option>
                    ))}
                </Select>
            </div>
            <div className="panel">
                <MovementTable movements={movements.data} withProduct />
            </div>
            <Pagination page={movements} />
        </>
    );
}
