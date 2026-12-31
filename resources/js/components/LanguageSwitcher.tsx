import { router, usePage } from '@inertiajs/react';
import { useEffect } from 'react';
import type { SharedProps } from '@/types';
import { useT } from '@/hooks/useT';

export function LanguageSwitcher() {
    const { locale } = usePage<SharedProps>().props;
    const t = useT();

    useEffect(() => {
        document.documentElement.lang = locale;
    }, [locale]);

    return (
        <select
            className="min-h-11 max-w-32 rounded-xl border border-wine/15 bg-white px-2 text-sm"
            value={locale}
            aria-label={t('common.language')}
            onChange={(e) => router.post('/locale', { locale: e.target.value })}
        >
            <option value="en">{t('common.english')}</option>
            <option value="gu">{t('common.gujarati')}</option>
        </select>
    );
}
