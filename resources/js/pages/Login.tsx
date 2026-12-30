import { Head, useForm } from '@inertiajs/react';
import type { FormEvent, ReactNode } from 'react';

import { Field } from '@/components/ui';

export default function Login() {
    const form = useForm({ email: '', password: '', remember: false });
    const submit = (event: FormEvent) => {
        event.preventDefault();
        form.post('/login', { onError: () => form.reset('password') });
    };

    return (
        <main className="grid min-h-svh place-items-center p-4">
            <Head title="Sign in" />
            <form onSubmit={submit} className="panel w-full max-w-sm space-y-4 p-6">
                <img src="/favicon.svg" alt="" className="size-10" />
                <h1 className="text-xl font-bold">Sign in to Inventory Manager</h1>
                <Field label="Email" type="email" autoComplete="username" required autoFocus value={form.data.email} onChange={(e) => form.setData('email', e.target.value)} error={form.errors.email} />
                <Field label="Password" type="password" autoComplete="current-password" required value={form.data.password} onChange={(e) => form.setData('password', e.target.value)} error={form.errors.password} />
                <label className="flex items-center gap-2 text-sm">
                    <input type="checkbox" className="size-4 accent-brand" checked={form.data.remember} onChange={(e) => form.setData('remember', e.target.checked)} />
                    Keep me signed in
                </label>
                <button className="btn w-full" disabled={form.processing}>
                    Sign in
                </button>
            </form>
        </main>
    );
}

Login.layout = (page: ReactNode) => page;
