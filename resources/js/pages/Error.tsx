import { Head, Link } from '@inertiajs/react';
import type { ReactNode } from 'react';

const MESSAGES: Record<number, string> = {
    403: 'You do not have permission to open this page.',
    404: 'This page does not exist.',
    429: 'Too many requests. Wait a minute and try again.',
};

export default function ErrorPage({ code }: { code: number }) {
    const message = MESSAGES[code] ?? 'Something went wrong on our side. Try again in a moment.';
    return (
        <main className="grid min-h-svh place-content-center gap-4 p-4 text-center">
            <Head title={`Error ${code}`} />
            <h1 className="text-xl font-bold">{message}</h1>
            <Link href="/" className="btn mx-auto">
                Go to the overview
            </Link>
        </main>
    );
}

ErrorPage.layout = (page: ReactNode) => page;
