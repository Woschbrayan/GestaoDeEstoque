import { Link, router, usePage } from '@inertiajs/react';
import { useState, type ReactNode } from 'react';

import type { SharedProps } from '@/types';

export function Layout({ children }: { children: ReactNode }) {
    const { props, url } = usePage<SharedProps>();
    const { user, status, errors, appName } = props;
    const [openOn, setOpenOn] = useState<string | null>(null);
    const open = openOn === url; // Navigating closes the menu.

    const links = [
        { href: '/', label: 'Overview', show: true },
        { href: '/products', label: 'Products', show: true },
        { href: '/movements', label: 'Movements', show: true },
        { href: '/categories', label: 'Categories', show: user?.managesCatalog },
        { href: '/reports', label: 'Reports', show: user?.managesCatalog },
        { href: '/users', label: 'Users', show: user?.role === 'admin' },
        { href: '/account', label: 'Account', show: true },
    ].filter((link) => link.show);
    const path = url.split('?')[0];
    const isCurrent = (href: string) => (href === '/' ? path === '/' : path.startsWith(href));
    const pageErrors = ['archive', 'category', 'session'].map((key) => errors[key]).filter(Boolean);

    return (
        <div className="lg:grid lg:min-h-svh lg:grid-cols-[220px_1fr]">
            <a href="#content" className="btn sr-only focus:not-sr-only focus:absolute focus:z-10">
                Skip to content
            </a>
            <header className="border-b border-line bg-white p-4 lg:border-r lg:border-b-0">
                <div className="flex items-center justify-between lg:sticky lg:top-4 lg:block">
                    <div className="flex items-center gap-2 font-bold lg:mb-6">
                        <img src="/favicon.svg" alt="" className="size-7" />
                        {appName}
                    </div>
                    <button type="button" className="btn-plain lg:hidden" aria-expanded={open} aria-controls="menu" onClick={() => setOpenOn(open ? null : url)}>
                        Menu
                    </button>
                    <nav id="menu" aria-label="Main" className={`${open ? 'block' : 'hidden'} absolute inset-x-0 top-[73px] z-10 border-b border-line bg-white p-4 lg:static lg:block lg:border-0 lg:p-0`}>
                        <ul className="space-y-1">
                            {links.map((link) => (
                                <li key={link.href}>
                                    <Link
                                        href={link.href}
                                        aria-current={isCurrent(link.href) ? 'page' : undefined}
                                        className="block rounded-md px-3 py-2 text-sm font-medium hover:bg-paper aria-[current=page]:bg-brand aria-[current=page]:text-white"
                                    >
                                        {link.label}
                                    </Link>
                                </li>
                            ))}
                        </ul>
                        <div className="mt-6 border-t border-line pt-4 text-sm">
                            <p className="px-3 text-muted">{user?.name}</p>
                            <button type="button" className="mt-1 w-full rounded-md px-3 py-2 text-left font-medium hover:bg-paper" onClick={() => router.post('/logout')}>
                                Sign out
                            </button>
                        </div>
                    </nav>
                </div>
            </header>
            <main id="content" className="mx-auto w-full max-w-6xl min-w-0 p-4 sm:p-8">
                <div aria-live="polite">
                    {status && <p className="mb-4 rounded-md border border-brand bg-[#e7f1ec] px-4 py-3 text-sm">{status}</p>}
                    {pageErrors.map((error) => (
                        <p key={error} className="mb-4 rounded-md border border-low bg-[#fbece5] px-4 py-3 text-sm">
                            {error}
                        </p>
                    ))}
                </div>
                {children}
            </main>
        </div>
    );
}
