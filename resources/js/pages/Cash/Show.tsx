import { Head, Link, useForm, usePage } from '@inertiajs/react';
import { useState } from 'react';
import AppLayout from '@/layouts/AppLayout';
import { Button } from '@/components/ui/button';
import { Card } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Textarea } from '@/components/ui/textarea';
import { useT } from '@/hooks/useT';
import { formatDate, money } from '@/lib/utils';
import type { SharedProps } from '@/types';

export default function CashShow({ account, receipts, totals }: any) {
    const t = useT();
    const { auth } = usePage<SharedProps>().props;
    const [showForm, setShowForm] = useState(false);
    const form = useForm({
        amount: '',
        received_on: new Date().toISOString().slice(0, 10),
        notes: '',
    });

    return (
        <AppLayout title={account.giver_name}>
            <Head title={account.giver_name} />
            <Link href="/cash" className="mb-3 inline-block text-sm text-wine">{t('common.back')}</Link>
            <div className="grid grid-cols-3 gap-2">
                <Card className="p-3"><p className="text-xs">{t('cash.received')}</p><p className="font-serif text-lg text-wine md:text-2xl">{money(totals.received)}</p></Card>
                <Card className="p-3"><p className="text-xs">{t('cash.spent')}</p><p className="font-serif text-lg text-wine md:text-2xl">{money(totals.spent)}</p></Card>
                <Card className="p-3"><p className="text-xs">{t('cash.to_return')}</p><p className="font-serif text-lg text-wine md:text-2xl">{money(totals.remaining)}</p></Card>
            </div>
            <Card className="mt-4 text-sm">
                <p>{t('cash.giver')}: {account.giver_name}</p>
                <p>{t('cash.holder')}: {account.holder_name}</p>
                {account.notes && <p>{account.notes}</p>}
            </Card>
            {auth.permissions.write && (
                <>
                    <Button className="mt-4 w-full md:hidden" variant={showForm ? 'outline' : 'default'} onClick={() => setShowForm((value) => !value)}>
                        {showForm ? t('common.close') : t('cash.add_receipt')}
                    </Button>
                    <Card className={`mt-4 ${showForm ? '' : 'hidden md:block'}`}>
                    <h2 className="mb-3 font-semibold">{t('cash.add_receipt')}</h2>
                    <form className="grid gap-3 md:grid-cols-2" onSubmit={(e) => { e.preventDefault(); form.post(`/cash/${account.id}/receipts`, { onSuccess: () => { form.reset('amount', 'notes'); setShowForm(false); } }); }}>
                        <div>
                            <Label>{t('cash.amount')}</Label>
                            <Input type="number" step="0.01" value={form.data.amount} onChange={(e) => form.setData('amount', e.target.value)} />
                            {form.errors.amount && <p className="mt-1 text-sm text-red-700">{form.errors.amount}</p>}
                        </div>
                        <div>
                            <Label>{t('cash.received_on')}</Label>
                            <Input type="date" value={form.data.received_on} onChange={(e) => form.setData('received_on', e.target.value)} />
                        </div>
                        <div className="md:col-span-2">
                            <Label>{t('cash.notes')}</Label>
                            <Textarea value={form.data.notes} onChange={(e) => form.setData('notes', e.target.value)} />
                        </div>
                        <Button disabled={form.processing}>{t('cash.save_receipt')}</Button>
                    </form>
                    </Card>
                </>
            )}
            <div className="mt-4 space-y-3">
                {receipts.map((receipt: any, index: number) => (
                    <Card key={receipt.id}>
                        <h2 className="font-semibold">{t('cash.receipt_number', { number: index + 1 })} · {money(receipt.amount)}</h2>
                        <p className="text-sm text-ink/70">{formatDate(receipt.received_on)}</p>
                        {receipt.notes && <p className="text-sm">{receipt.notes}</p>}
                        <div className="mt-3 grid grid-cols-2 gap-2 text-sm">
                            <div><p className="text-ink/60">{t('cash.spent')}</p><p>{money(receipt.spent)}</p></div>
                            <div><p className="text-ink/60">{t('cash.remaining')}</p><p>{money(receipt.remaining)}</p></div>
                        </div>
                        <div className="mt-3 space-y-2">
                            {receipt.expenses.length === 0 && <p className="text-sm text-ink/60">{t('cash.no_expenses')}</p>}
                            {receipt.expenses.map((expense: any) => (
                                <div key={`${receipt.id}-${expense.id}`} className="flex justify-between text-sm">
                                    <Link href={`/expenses/${expense.id}`} className="text-wine">{expense.name}</Link>
                                    <span>{money(expense.amount)}</span>
                                </div>
                            ))}
                        </div>
                    </Card>
                ))}
            </div>
        </AppLayout>
    );
}
