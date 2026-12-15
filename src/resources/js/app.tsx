import { createInertiaApp, type ResolvedComponent } from '@inertiajs/react';
import { createRoot } from 'react-dom/client';
import AppLayout from '@/layouts/AppLayout';

const appName = import.meta.env.VITE_APP_NAME || 'Access Manager';

createInertiaApp({
    title: (title) => (title ? `${title} – ${appName}` : appName),

    resolve: (name) => {
        const pages = import.meta.glob<ResolvedComponent>('./pages/**/*.tsx', {
            eager: true,
            import: 'default',
        });

        const page = pages[`./pages/${name}.tsx`];

        if (!page) {
            throw new Error(`Inertia page not found: ${name}`);
        }

        return page;
    },

    layout: () => AppLayout,

    setup({ el, App, props }) {
        createRoot(el).render(<App {...props} />);
    },
});
