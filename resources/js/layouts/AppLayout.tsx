import { Link, router, usePage } from '@inertiajs/react';
import { Banknote, CalendarHeart, CreditCard, FileBarChart, HeartHandshake, History, Home, Image, Menu, Send, Users, Wallet } from 'lucide-react';
import { ReactNode, useEffect, useState } from 'react';
import { Flash } from '@/components/Flash';
import { LanguageSwitcher } from '@/components/LanguageSwitcher';
import { useT } from '@/hooks/useT';
import type { SharedProps } from '@/types';

const items = [
    { href: '/dashboard', key: 'nav.dashboard', icon: Home },
    { href: '/wedding', key: 'nav.wedding', icon: HeartHandshake },
    { href: '/guests', key: 'nav.guests', icon: Users },
    { href: '/invitations', key: 'nav.invitations', icon: Image },
    { href: '/share', key: 'nav.share', icon: Send },
    { href: '/expenses/general', key: 'nav.general_expenses', icon: Wallet },
    { href: '/expenses/member', key: 'nav.member_expenses', icon: CreditCard },
    { href: '/cash', key: 'nav.cash', icon: Banknote },
    { href: '/reports', key: 'nav.reports', icon: FileBarChart },
    { href: '/templates', key: 'nav.templates', icon: CalendarHeart },
    { href: '/family', key: 'nav.family', icon: Users },
    { href: '/activity', key: 'nav.activity', icon: History },
    { href: '/profile', key: 'nav.profile', icon: Menu },
];

const mobileItems = [
    { href: '/dashboard', key: 'nav.dashboard', icon: Home, match: (path: string) => path.startsWith('/dashboard') },
    { href: '/expenses/general', key: 'nav.expenses', icon: Wallet, match: (path: string) => path.startsWith('/expenses') },
    { href: '/cash', key: 'nav.cash', icon: Banknote, match: (path: string) => path.startsWith('/cash') },
    { href: '/share', key: 'nav.share', icon: Send, match: (path: string) => path.startsWith('/share') },
];

const moreItems = items.filter((item) => !['/dashboard', '/expenses/general', '/cash', '/share'].includes(item.href));

export default function AppLayout({ children, title }: { children: ReactNode; title?: string }) {
    const t = useT();
    const { auth } = usePage<SharedProps>().props;
    const [open, setOpen] = useState(false);
    const path = usePage().url;
    const moreActive = moreItems.some((item) => path.startsWith(item.href));

    useEffect(() => {
        setOpen(false);
    }, [path]);

    return (
        <div className="min-h-dvh bg-paper">
            <aside className="fixed inset-y-0 left-0 hidden w-64 border-r border-wine/10 bg-white p-5 lg:block">
                <div className="mb-8 flex items-center gap-3">
                    <img src="/icons/logo.png" alt="" className="h-12 w-12 rounded-2xl object-cover" />
                    <div>
                        <p className="font-serif text-2xl text-wine">{t('app.name')}</p>
                        <p className="text-sm text-ink/70">{auth.wedding ? `${auth.wedding.bride_name} & ${auth.wedding.groom_name}` : auth.family?.name}</p>
                    </div>
                </div>
                <nav className="space-y-1">
                    {items.map((item) => (
                        <Link key={item.href} href={item.href} className={`flex min-h-11 items-center gap-3 rounded-xl px-3 text-sm ${path.startsWith(item.href) ? 'bg-wine text-white' : 'hover:bg-paper'}`}>
                            <item.icon className="h-4 w-4" />
                            {t(item.key)}
                        </Link>
                    ))}
                </nav>
            </aside>

            <div className="lg:pl-64">
                <header className="sticky top-0 z-20 flex items-center justify-between gap-2 border-b border-wine/10 bg-paper/95 px-4 py-3 backdrop-blur">
                    <div className="min-w-0">
                        {title ? (
                            <h1 className="truncate text-base font-semibold lg:text-lg">{title}</h1>
                        ) : (
                            <p className="truncate font-serif text-lg text-wine">{t('app.name')}</p>
                        )}
                    </div>
                    <div className="flex shrink-0 items-center gap-2">
                        <LanguageSwitcher />
                        <button className="min-h-11 rounded-xl border border-wine/15 bg-white px-3 text-sm" onClick={() => router.post('/logout')}>
                            {t('nav.logout')}
                        </button>
                    </div>
                </header>
                <main className="px-4 py-4 pb-28 lg:px-8 lg:pb-8">
                    <Flash />
                    {children}
                </main>
            </div>

            <nav className="fixed inset-x-0 bottom-0 z-50 grid grid-cols-5 border-t border-wine/10 bg-white pb-[env(safe-area-inset-bottom)] lg:hidden">
                {mobileItems.map((item) => (
                    <Link key={item.href} href={item.href} className={`flex min-h-14 flex-col items-center justify-center px-1 text-center text-[11px] leading-tight ${item.match(path) ? 'text-wine' : 'text-ink/70'}`}>
                        <item.icon className="mb-1 h-5 w-5" />
                        {t(item.key)}
                    </Link>
                ))}
                <button className={`flex min-h-14 flex-col items-center justify-center px-1 text-center text-[11px] leading-tight ${open || moreActive ? 'text-wine' : 'text-ink/70'}`} onClick={() => setOpen((value) => !value)}>
                    <Menu className="mb-1 h-5 w-5" />
                    {t('nav.more')}
                </button>
            </nav>

            {open && (
                <div className="fixed inset-x-0 top-0 bottom-[calc(3.5rem+env(safe-area-inset-bottom))] z-40 bg-black/30 lg:hidden" onClick={() => setOpen(false)}>
                    <div className="absolute inset-x-0 bottom-0 max-h-[70dvh] overflow-y-auto rounded-t-3xl bg-white p-4" onClick={(event) => event.stopPropagation()}>
                        <div className="grid grid-cols-2 gap-2">
                            {moreItems.map((item) => (
                                <Link
                                    key={item.href}
                                    href={item.href}
                                    className={`min-h-12 rounded-xl px-3 py-3 text-sm ${path.startsWith(item.href) ? 'bg-wine text-white' : 'bg-paper'}`}
                                    onClick={() => setOpen(false)}
                                >
                                    {t(item.key)}
                                </Link>
                            ))}
                        </div>
                    </div>
                </div>
            )}
        </div>
    );
}
