import { Head, Link, router, usePage } from '@inertiajs/react';
import { useState } from 'react';
import AppLayout from '@/layouts/AppLayout';
import { Button } from '@/components/ui/button';
import { Card } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Pagination } from '@/components/Pagination';
import { ExpenseForm } from '@/components/ExpenseForm';
import { useT } from '@/hooks/useT';
import { formatDate, money } from '@/lib/utils';
import type { SharedProps } from '@/types';

export default function ExpenseIndex({ expenses, filters, members, cashAccounts, total, paid, remaining, type, titleKey }: any) {
    const t = useT();
    const { auth } = usePage<SharedProps>().props;
    const [showForm, setShowForm] = useState(false);

    return (
        <AppLayout title={t(titleKey)}>
            <Head title={t(titleKey)} />
            <div className="mb-4 grid grid-cols-2 gap-2">
                <Link href="/expenses/general" className={`flex min-h-11 items-center justify-center rounded-xl px-3 text-sm ${type === 'general' ? 'bg-wine text-white' : 'border border-wine/15 bg-white'}`}>{t('expenses.general')}</Link>
                <Link href="/expenses/member" className={`flex min-h-11 items-center justify-center rounded-xl px-3 text-sm ${type === 'member' ? 'bg-wine text-white' : 'border border-wine/15 bg-white'}`}>{t('expenses.member')}</Link>
            </div>
            <div className="mb-4 grid grid-cols-3 gap-2">
                <Card className="p-3">
                    <p className="text-xs text-ink/70">{t('expenses.total')}</p>
                    <p className="font-serif text-lg text-wine md:text-2xl">{money(total)}</p>
                </Card>
                <Card className="p-3">
                    <p className="text-xs text-ink/70">{t('expenses.paid')}</p>
                    <p className="font-serif text-lg text-wine md:text-2xl">{money(paid)}</p>
                </Card>
                <Card className="p-3">
                    <p className="text-xs text-ink/70">{t('expenses.remaining')}</p>
                    <p className="font-serif text-lg text-wine md:text-2xl">{money(remaining)}</p>
                </Card>
            </div>
            <div className="mb-4 flex flex-col gap-2 md:flex-row">
                <Input placeholder={t('common.search')} defaultValue={filters.search || ''} onKeyDown={(e) => e.key === 'Enter' && router.get(window.location.pathname, { search: (e.target as HTMLInputElement).value, member_id: filters.member_id })} />
                {type === 'member' && (
                    <select className="min-h-11 rounded-xl border px-3" defaultValue={filters.member_id || ''} onChange={(e) => router.get(window.location.pathname, { search: filters.search, member_id: e.target.value })}>
                        <option value="">{t('expenses.members')}</option>
                        {members.map((member: any) => <option key={member.id} value={member.id}>{member.name}</option>)}
                    </select>
                )}
            </div>
            {auth.permissions.write && (
                <>
                    <Button className="mb-4 w-full md:hidden" variant={showForm ? 'outline' : 'default'} onClick={() => setShowForm((value) => !value)}>
                        {showForm ? t('common.close') : t('expenses.add')}
                    </Button>
                    <Card className={`mb-4 ${showForm ? '' : 'hidden md:block'}`}>
                        <ExpenseForm
                            type={type}
                            members={members}
                            cashAccounts={cashAccounts}
                            showPaymentFields
                            submitLabel={t('expenses.add')}
                            onSubmit={(form) => form.post('/expenses', { forceFormData: true, onSuccess: () => { form.reset(); setShowForm(false); } })}
                        />
                    </Card>
                </>
            )}
            <div className="space-y-3">
                {expenses.data.length === 0 && <p className="text-sm text-ink/60">{t('common.empty')}</p>}
                {expenses.data.map((expense: any) => (
                    <Card key={expense.id}>
                        <div className="flex items-start justify-between gap-3">
                            <div className="min-w-0">
                                <Link href={`/expenses/${expense.id}`} className="font-semibold text-wine">{expense.name}</Link>
                                <p className="text-sm text-ink/70">{formatDate(expense.expense_date)}</p>
                                {expense.members?.length > 0 && <p className="text-sm text-ink/70">{expense.members.map((member: any) => member.name).join(', ')}</p>}
                                {expense.description && <p className="mt-1 text-sm">{expense.description}</p>}
                                <p className="mt-1 text-sm text-ink/70">
                                    {t('expenses.paid')} {money(expense.total_paid)} · {t('expenses.remaining')} {money(expense.remaining_amount)}
                                </p>
                            </div>
                            <div className="shrink-0 text-right">
                                <p className="font-semibold">{money(expense.total_deal_amount)}</p>
                                <p className="text-xs text-ink/60">{t(`status.${expense.payment_status}`)}</p>
                            </div>
                        </div>
                    </Card>
                ))}
            </div>
            <Pagination links={expenses.links} />
        </AppLayout>
    );
}
