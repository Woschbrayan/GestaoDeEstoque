import { useForm } from '@inertiajs/react';
import { useState, type FormEvent } from 'react';

import { Field, PageHeader, Select } from '@/components/ui';
import { ROLE_LABELS } from '@/format';
import type { Role } from '@/types';

type User = { id: number; name: string; email: string; role: Role; active: boolean };

function UserForm({ user, onDone }: { user?: User; onDone: () => void }) {
    const form = useForm({ name: user?.name ?? '', email: user?.email ?? '', role: user?.role ?? ('operator' as Role), active: user?.active ?? true, password: '' });
    const submit = (event: FormEvent) => {
        event.preventDefault();
        const options = { preserveScroll: true, onSuccess: onDone };
        if (user) form.put(`/users/${user.id}`, options);
        else form.post('/users', options);
    };
    return (
        <form onSubmit={submit} className="grid gap-4 sm:grid-cols-2">
            <Field label="Name" required maxLength={120} value={form.data.name} onChange={(e) => form.setData('name', e.target.value)} error={form.errors.name} />
            <Field label="Email" type="email" required maxLength={190} value={form.data.email} onChange={(e) => form.setData('email', e.target.value)} error={form.errors.email} />
            <Select label="Role" value={form.data.role} onChange={(e) => form.setData('role', e.target.value as Role)} error={form.errors.role}>
                {Object.entries(ROLE_LABELS).map(([value, label]) => (
                    <option key={value} value={value}>
                        {label}
                    </option>
                ))}
            </Select>
            <Field label={user ? 'New password (optional)' : 'Password'} type="password" autoComplete="new-password" required={!user} hint="At least 10 characters" value={form.data.password} onChange={(e) => form.setData('password', e.target.value)} error={form.errors.password} />
            {user && (
                <label className="flex items-center gap-2 text-sm sm:col-span-2">
                    <input type="checkbox" className="size-4 accent-brand" checked={form.data.active} onChange={(e) => form.setData('active', e.target.checked)} />
                    Can sign in
                </label>
            )}
            <div className="flex gap-2 sm:col-span-2">
                <button className="btn" disabled={form.processing}>
                    {user ? 'Save user' : 'Create user'}
                </button>
                <button type="button" className="btn-plain" onClick={onDone}>
                    Cancel
                </button>
            </div>
        </form>
    );
}

export default function Users({ users }: { users: User[] }) {
    const [editing, setEditing] = useState<number | 'new' | null>(null);
    const close = () => setEditing(null);

    return (
        <>
            <PageHeader title="Users">
                <button type="button" className="btn" onClick={() => setEditing('new')}>
                    New user
                </button>
            </PageHeader>
            <div className="panel max-w-3xl divide-y divide-line">
                {editing === 'new' && (
                    <div className="p-4">
                        <UserForm onDone={close} />
                    </div>
                )}
                {users.map((user) => (
                    <div key={user.id} className="p-4">
                        {editing === user.id ? (
                            <UserForm user={user} onDone={close} />
                        ) : (
                            <div className="flex flex-wrap items-center justify-between gap-2">
                                <div className="min-w-0">
                                    <p className="font-semibold">{user.name}</p>
                                    <p className="text-sm break-words text-muted">
                                        {user.email} · {ROLE_LABELS[user.role]}
                                        {!user.active && ' · inactive'}
                                    </p>
                                </div>
                                <button type="button" className="btn-plain" aria-label={`Edit ${user.name}`} onClick={() => setEditing(user.id)}>
                                    Edit
                                </button>
                            </div>
                        )}
                    </div>
                ))}
            </div>
        </>
    );
}
