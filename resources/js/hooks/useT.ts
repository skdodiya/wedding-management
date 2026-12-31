import { usePage } from '@inertiajs/react';
import type { SharedProps } from '@/types';

export function useT() {
    const { locale, translations } = usePage<SharedProps>().props;

    return (key: string, replace: Record<string, string | number> = {}) => {
        let text = translations[locale]?.[key] ?? translations.en?.[key] ?? key;
        Object.entries(replace).forEach(([name, value]) => {
            text = text.replace(`:${name}`, String(value));
        });
        return text;
    };
}
