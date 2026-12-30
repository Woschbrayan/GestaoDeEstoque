import '../css/app.css';

import { createInertiaApp } from '@inertiajs/react';
import type { ComponentType, ReactNode } from 'react';
import { createRoot } from 'react-dom/client';

import { Layout } from '@/components/Layout';

type Page = { default: ComponentType & { layout?: (page: ReactNode) => ReactNode } };

const pages = import.meta.glob<Page>('./pages/**/*.tsx');

createInertiaApp({
    title: (title) => (title ? `${title} · Inventory Manager` : 'Inventory Manager'),
    resolve: async (name) => {
        const page = await pages[`./pages/${name}.tsx`]();
        page.default.layout ??= (content) => <Layout>{content}</Layout>;
        return page.default;
    },
    setup({ el, App, props }) {
        if (el) createRoot(el).render(<App {...props} />);
    },
    progress: { color: '#0f5f4a' },
});
