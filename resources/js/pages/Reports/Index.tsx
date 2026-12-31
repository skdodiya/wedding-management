import { Head, router } from '@inertiajs/react';
import { Bar, BarChart, CartesianGrid, ResponsiveContainer, Tooltip, XAxis, YAxis } from 'recharts';
import AppLayout from '@/layouts/AppLayout';
import { Card } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { useT } from '@/hooks/useT';
import { money } from '@/lib/utils';

function GroupList({ title, rows }: { title: string; rows: any[] }) {
    const t = useT();
    return (
        <Card>
            <h2 className="mb-3 font-semibold">{title}</h2>
            {rows.length === 0 && <p className="text-sm text-ink/60">{t('common.empty')}</p>}
            <div className="space-y-2">
                {rows.map((item) => (
                    <div key={item.label} className="flex flex-col gap-1 text-sm md:flex-row md:justify-between">
                        <span>{item.label}</span>
                        <span>{money(item.amount)}</span>
                    </div>
                ))}
            </div>
        </Card>
    );
}

export default function ReportsIndex({ report, filters, members }: any) {
    const t = useT();
    const chartData = (report.by_date || []).map((item: any) => ({ name: item.label, amount: Number(item.amount) }));
    const apply = (next: Record<string, string>) => router.get('/reports', { ...filters, ...next });

    return (
        <AppLayout title={t('reports.title')}>
            <Head title={t('reports.title')} />
            <div className="mb-4 grid gap-2 md:grid-cols-3">
                <select className="min-h-11 rounded-xl border px-3" defaultValue={filters.expense_type || ''} onChange={(e) => apply({ expense_type: e.target.value })}>
                    <option value="">{t('common.all')}</option>
                    <option value="general">{t('expenses.general')}</option>
                    <option value="member">{t('expenses.member')}</option>
                </select>
                <select className="min-h-11 rounded-xl border px-3" defaultValue={filters.member_id || ''} onChange={(e) => apply({ member_id: e.target.value })}>
                    <option value="">{t('expenses.members')}</option>
                    {members.map((member: any) => <option key={member.id} value={member.id}>{member.name}</option>)}
                </select>
                <div className="grid grid-cols-2 gap-2">
                    <Input type="date" defaultValue={filters.from || ''} onChange={(e) => apply({ from: e.target.value })} />
                    <Input type="date" defaultValue={filters.to || ''} onChange={(e) => apply({ to: e.target.value })} />
                </div>
            </div>
            <div className="mb-4 flex flex-wrap gap-2">
                <a className="inline-flex min-h-11 items-center rounded-xl border bg-white px-4 text-sm" href={`/reports/pdf?${new URLSearchParams(filters).toString()}`}>{t('reports.export_pdf')}</a>
                <a className="inline-flex min-h-11 items-center rounded-xl border bg-white px-4 text-sm" href={`/reports/excel?${new URLSearchParams(filters).toString()}`}>{t('reports.export_excel')}</a>
            </div>
            <div className="mb-4 grid grid-cols-3 gap-2">
                <Card className="p-3">
                    <p className="text-xs text-ink/70">{t('expenses.total')}</p>
                    <p className="font-serif text-lg text-wine md:text-2xl">{money(report.totals.amount)}</p>
                </Card>
                <Card className="p-3">
                    <p className="text-xs text-ink/70">{t('expenses.paid')}</p>
                    <p className="font-serif text-lg text-wine md:text-2xl">{money(report.totals.paid)}</p>
                </Card>
                <Card className="p-3">
                    <p className="text-xs text-ink/70">{t('expenses.remaining')}</p>
                    <p className="font-serif text-lg text-wine md:text-2xl">{money(report.totals.remaining)}</p>
                </Card>
            </div>
            <Card className="mt-4">
                <div className="h-72 w-full">
                    {chartData.length === 0 ? (
                        <p className="text-sm text-ink/60">{t('common.empty')}</p>
                    ) : (
                        <ResponsiveContainer width="100%" height="100%">
                            <BarChart data={chartData} margin={{ top: 8, right: 8, left: 0, bottom: 24 }}>
                                <CartesianGrid strokeDasharray="3 3" />
                                <XAxis dataKey="name" tick={{ fontSize: 12 }} />
                                <YAxis />
                                <Tooltip />
                                <Bar dataKey="amount" fill="#7a3045" />
                            </BarChart>
                        </ResponsiveContainer>
                    )}
                </div>
            </Card>
            <div className="mt-4 grid gap-4 lg:grid-cols-2">
                <GroupList title={t('reports.by_member')} rows={report.by_member} />
                <GroupList title={t('reports.by_date')} rows={report.by_date} />
                <GroupList title={t('reports.by_cash')} rows={report.by_cash} />
            </div>
            <div className="mt-4 space-y-3">
                {report.rows.map((row: any) => (
                    <Card key={row.id}>
                        <p className="font-semibold">{row.name}</p>
                        <p className="text-sm text-ink/70">{row.expense_date} · {row.members || t(`expenses.${row.expense_type}`)}</p>
                        <p className="text-sm">{money(row.amount)} · {t('expenses.paid')} {money(row.paid)} · {t('expenses.remaining')} {money(row.remaining)}</p>
                    </Card>
                ))}
            </div>
        </AppLayout>
    );
}
