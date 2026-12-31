import '../css/app.css';
import { createInertiaApp } from '@inertiajs/react';
import { createRoot } from 'react-dom/client';
import type { ComponentType } from 'react';

createInertiaApp({
    title: (title) => (title ? `${title} · VU Wedding` : 'VU Wedding'),
    resolve: (name) => {
        const pages = import.meta.glob('./pages/**/*.tsx', { eager: true }) as Record<string, { default: ComponentType }>;
        return pages[`./pages/${name}.tsx`];
    },
    setup({ el, App, props }) {
        if (!el) {
            return;
        }
        createRoot(el).render(<App {...props} />);
    },
    progress: {
        color: '#7a3045',
    },
});

if ('serviceWorker' in navigator) {
    window.addEventListener('load', () => {
        navigator.serviceWorker.register('/sw.js').catch(() => undefined);
    });
}
