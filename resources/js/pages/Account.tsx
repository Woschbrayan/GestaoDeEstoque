import { router, useForm } from '@inertiajs/react';
import type { FormEvent } from 'react';

import { Empty, Field, PageHeader, Panel, Select } from '@/components/ui';
import { formatDateTime } from '@/format';

type Token = { id: number; name: string; canWrite: boolean; lastUsedAt: string | null };

function PasswordForm() {
    const form = useForm({ current_password: '', password: '', password_confirmation: '' });
    const submit = (event: FormEvent) => {
        event.preventDefault();
        form.put('/account/password', { preserveScroll: true, onSuccess: () => form.reset(), onError: () => form.reset() });
    };
    return (
        <form onSubmit={submit} className="space-y-4 p-4">
            <Field label="Current password" type="password" autoComplete="current-password" required value={form.data.current_password} onChange={(e) => form.setData('current_password', e.target.value)} error={form.errors.current_password} />
            <Field label="New password" type="password" autoComplete="new-password" required hint="At least 10 characters" value={form.data.password} onChange={(e) => form.setData('password', e.target.value)} error={form.errors.password} />
            <Field label="Repeat the new password" type="password" autoComplete="new-password" required value={form.data.password_confirmation} onChange={(e) => form.setData('password_confirmation', e.target.value)} />
            <button className="btn" disabled={form.processing}>
                Change password
            </button>
        </form>
    );
}

function TokenForm() {
    const form = useForm({ name: '', can_write: false });
    const submit = (event: FormEvent) => {
        event.preventDefault();
        form.post('/account/tokens', { preserveScroll: true, onSuccess: () => form.reset() });
    };
    return (
        <form onSubmit={submit} className="grid items-end gap-3 p-4 sm:grid-cols-[1fr_1fr_auto]">
            <Field label="Token name" required maxLength={80} value={form.data.name} onChange={(e) => form.setData('name', e.target.value)} error={form.errors.name} />
            <Select label="Access" value={form.data.can_write ? 'write' : 'read'} onChange={(e) => form.setData('can_write', e.target.value === 'write')}>
                <option value="read">Read stock</option>
                <option value="write">Read and record movements</option>
            </Select>
            <button className="btn" disabled={form.processing}>
                Create token
            </button>
        </form>
    );
}

export default function Account({ email, tokens, newToken }: { email: string; tokens: Token[]; newToken: string | null }) {
    const revoke = (token: Token) => {
        if (confirm(`Revoke "${token.name}"? Systems that use it will stop working.`)) router.delete(`/account/tokens/${token.id}`, { preserveScroll: true });
    };

    return (
        <>
            <PageHeader title="Account" />
            <div className="grid items-start gap-6 lg:grid-cols-[1fr_1.5fr]">
                <Panel title={`Password for ${email}`}>
                    <PasswordForm />
                </Panel>
                <Panel title="API tokens">
                    {newToken && (
                        <div className="border-b border-line bg-[#e7f1ec] p-4 text-sm">
                            <p className="font-semibold">Copy this token now. It will not be shown again.</p>
                            <code className="mt-2 block break-all">{newToken}</code>
                        </div>
                    )}
                    <TokenForm />
                    <ul className="divide-y divide-line border-t border-line">
                        {tokens.length === 0 && (
                            <li>
                                <Empty>No tokens. Create one to connect another system.</Empty>
                            </li>
                        )}
                        {tokens.map((token) => (
                            <li key={token.id} className="flex flex-wrap items-center justify-between gap-2 p-4 text-sm">
                                <div>
                                    <p className="font-semibold">{token.name}</p>
                                    <p className="text-muted">
                                        {token.canWrite ? 'Read and record movements' : 'Read stock'} · {token.lastUsedAt ? `last used ${formatDateTime(token.lastUsedAt)}` : 'never used'}
                                    </p>
                                </div>
                                <button type="button" className="btn-plain" aria-label={`Revoke ${token.name}`} onClick={() => revoke(token)}>
                                    Revoke
                                </button>
                            </li>
                        ))}
                    </ul>
                </Panel>
            </div>
        </>
    );
}
