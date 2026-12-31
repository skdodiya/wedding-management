import { Head, Link } from '@inertiajs/react';
import AppLayout from '@/layouts/AppLayout';
import { Card } from '@/components/ui/card';
import { useT } from '@/hooks/useT';
import { formatDate, money } from '@/lib/utils';

export default function Dashboard({ stats, recentExpenses, recentActivities }: any) {
    const t = useT();
    const cards = [
        ['dashboard.guests', stats.guests],
        ['dashboard.generated', stats.invitations_generated],
        ['dashboard.sent', stats.invitations_sent],
        ['dashboard.pending', stats.invitations_pending],
        ['dashboard.general', money(stats.general_total)],
        ['dashboard.member', money(stats.member_total)],
        ['dashboard.expense_total', money(stats.expense_total)],
        ['dashboard.paid', money(stats.paid_total)],
        ['dashboard.outstanding', money(stats.outstanding_total)],
        ['dashboard.cash_remaining', money(stats.cash_remaining)],
    ];

    return (
        <AppLayout title={t('nav.dashboard')}>
            <Head title={t('nav.dashboard')} />
            <div className="grid grid-cols-2 gap-3 lg:grid-cols-3">
                {cards.map(([key, value]) => (
                    <Card key={String(key)}>
                        <p className="text-sm text-ink/70">{t(String(key))}</p>
                        <p className="mt-2 font-serif text-2xl text-wine">{value}</p>
                    </Card>
                ))}
            </div>
            <div className="mt-6 grid gap-4 lg:grid-cols-2">
                <Card>
                    <h2 className="mb-3 font-semibold">{t('dashboard.recent_expenses')}</h2>
                    {recentExpenses.length === 0 && <p className="text-sm text-ink/60">{t('common.empty')}</p>}
                    <div className="space-y-2">
                        {recentExpenses.map((expense: any) => (
                            <div key={expense.id} className="flex flex-col gap-1 text-sm sm:flex-row sm:justify-between">
                                <Link href={`/expenses/${expense.id}`} className="text-wine">{expense.name}</Link>
                                <span>{money(expense.total_deal_amount)} · {t('expenses.remaining')} {money(expense.remaining_amount)}</span>
                            </div>
                        ))}
                    </div>
                </Card>
                <Card>
                    <div className="mb-3 flex items-center justify-between gap-2">
                        <h2 className="font-semibold">{t('dashboard.recent_activity')}</h2>
                        <Link href="/activity" className="text-sm text-wine">{t('nav.activity')}</Link>
                    </div>
                    {recentActivities.length === 0 && <p className="text-sm text-ink/60">{t('common.empty')}</p>}
                    <div className="space-y-2">
                        {recentActivities.map((item: any) => (
                            <div key={item.id} className="text-sm">
                                <span className="font-medium">{item.user?.name || t('activity.system')}</span> · {t(`activity.${item.action}`) === `activity.${item.action}` ? item.action : t(`activity.${item.action}`)}
                            </div>
                        ))}
                    </div>
                </Card>
            </div>
        </AppLayout>
    );
}
