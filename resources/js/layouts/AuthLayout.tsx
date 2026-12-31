import { ReactNode } from 'react';
import { LanguageSwitcher } from '@/components/LanguageSwitcher';
import { Flash } from '@/components/Flash';
import { useT } from '@/hooks/useT';

export default function AuthLayout({ children }: { children: ReactNode }) {
    const t = useT();

    return (
        <div className="flex min-h-dvh items-center justify-center bg-paper px-4 py-8">
            <div className="w-full max-w-md rounded-3xl border border-wine/10 bg-white p-6 shadow-sm">
                <div className="mb-6 flex items-start justify-between gap-3">
                    <div className="flex items-center gap-3">
                        <img src="/icons/logo.png" alt="" className="h-14 w-14 rounded-2xl object-cover" />
                        <div>
                            <p className="font-serif text-3xl text-wine">{t('app.name')}</p>
                            <p className="text-sm text-ink/70">{t('app.tagline')}</p>
                        </div>
                    </div>
                    <LanguageSwitcher />
                </div>
                <Flash />
                {children}
            </div>
        </div>
    );
}
