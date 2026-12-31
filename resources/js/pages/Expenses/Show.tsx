import { Head, router, useForm, usePage } from '@inertiajs/react';
import { FormEvent, useState } from 'react';
import AppLayout from '@/layouts/AppLayout';
import { Button } from '@/components/ui/button';
import { Card } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Textarea } from '@/components/ui/textarea';
import { ExpenseForm } from '@/components/ExpenseForm';
import { FileDropzone } from '@/components/FileDropzone';
import { useT } from '@/hooks/useT';
import { formatDate, money } from '@/lib/utils';
import type { SharedProps } from '@/types';

export default function ExpenseShow({ expense, members, cashAccounts, modes }: any) {
    const t = useT();
    const { auth } = usePage<SharedProps>().props;
    const allocations = Object.fromEntries((expense.cash_allocations || []).map((allocation: any) => [allocation.cash_receipt_id, allocation.amount]));
    const cashAccountId = expense.cash_allocations?.[0]?.receipt?.cash_account_id || '';
    const [showPaymentForm, setShowPaymentForm] = useState(false);
    const [showPhotoForm, setShowPhotoForm] = useState(false);
    const [showEditForm, setShowEditForm] = useState(false);
    const paymentForm = useForm({
        amount: '',
        payment_date: new Date().toISOString().slice(0, 10),
        payment_mode: 'cash',
        transaction_reference: '',
        notes: '',
        is_advance: false,
    });
    const attachmentForm = useForm({
        attachments: [] as File[],
    });

    const addPayment = (event: FormEvent) => {
        event.preventDefault();
        paymentForm.post(`/expenses/${expense.id}/payments`, {
            onSuccess: () => {
                paymentForm.reset('amount', 'transaction_reference', 'notes');
                setShowPaymentForm(false);
            },
        });
    };

    const addAttachments = (event: FormEvent) => {
        event.preventDefault();
        attachmentForm.post(`/expenses/${expense.id}/attachments`, {
            forceFormData: true,
            onSuccess: () => {
                attachmentForm.reset();
                setShowPhotoForm(false);
            },
        });
    };

    return (
        <AppLayout title={expense.name}>
            <Head title={expense.name} />
            <div className="grid grid-cols-3 gap-2">
                <Card className="p-3">
                    <p className="text-xs text-ink/70">{t('expenses.deal')}</p>
                    <p className="font-serif text-lg text-wine md:text-2xl">{money(expense.total_deal_amount)}</p>
                </Card>
                <Card className="p-3">
                    <p className="text-xs text-ink/70">{t('expenses.paid')}</p>
                    <p className="font-serif text-lg text-wine md:text-2xl">{money(expense.total_paid)}</p>
                </Card>
                <Card className="p-3">
                    <p className="text-xs text-ink/70">{t('expenses.remaining')}</p>
                    <p className="font-serif text-lg text-wine md:text-2xl">{money(expense.remaining_amount)}</p>
                </Card>
            </div>
            <Card className="mt-4 space-y-1 text-sm">
                <p>{t('expenses.date')}: {formatDate(expense.expense_date)}</p>
                <p>{t('expenses.created_by')}: {expense.creator?.name || '—'}</p>
                <p>{t(`status.${expense.payment_status}`)}</p>
                {expense.members?.length > 0 && <p>{t('expenses.members')}: {expense.members.map((member: any) => member.name).join(', ')}</p>}
                {expense.description && <p>{expense.description}</p>}
                {expense.cash_allocations?.length > 0 && (
                    <div className="pt-2">
                        <p className="font-medium">{t('expenses.from_cash')}</p>
                        {expense.cash_allocations.map((allocation: any) => (
                            <p key={allocation.id}>
                                {allocation.receipt?.account?.giver_name} · {formatDate(allocation.receipt?.received_on)} · {money(allocation.amount)}
                            </p>
                        ))}
                    </div>
                )}
            </Card>
            <Card className="mt-4">
                <div className="mb-3 flex items-center justify-between gap-2">
                    <h2 className="font-semibold">{t('payments.title')}</h2>
                    {auth.permissions.write && Number(expense.remaining_amount) > 0 && (
                        <Button variant={showPaymentForm ? 'outline' : 'default'} onClick={() => setShowPaymentForm((value) => !value)}>
                            {showPaymentForm ? t('common.close') : t('payments.add')}
                        </Button>
                    )}
                </div>
                {(expense.payments || []).length === 0 && <p className="text-sm text-ink/60">{t('common.empty')}</p>}
                <div className="space-y-2">
                    {(expense.payments || []).map((payment: any) => (
                        <div key={payment.id} className="rounded-xl bg-paper p-3 text-sm">
                            <div className="flex items-start justify-between gap-3">
                                <div className="min-w-0">
                                    <p className="font-medium">{money(payment.amount)} · {t(`mode.${payment.payment_mode}`)}</p>
                                    <p className="text-ink/70">{formatDate(payment.payment_date)}{payment.is_advance ? ` · ${t('payments.advance')}` : ''}</p>
                                    {payment.transaction_reference && <p>{payment.transaction_reference}</p>}
                                    {payment.notes && <p>{payment.notes}</p>}
                                    {payment.reversed_at && <p className="text-red-700">{t('payments.reversed_label')}</p>}
                                </div>
                                {auth.permissions.delete && !payment.reversed_at && (
                                    <Button className="shrink-0 whitespace-nowrap px-3" variant="outline" onClick={() => confirm(t('payments.reverse')) && router.post(`/payments/${payment.id}/reverse`)}>
                                        {t('payments.reverse_short')}
                                    </Button>
                                )}
                            </div>
                        </div>
                    ))}
                </div>
                {auth.permissions.write && Number(expense.remaining_amount) > 0 && showPaymentForm && (
                    <form className="mt-4 grid gap-3 md:grid-cols-2" onSubmit={addPayment}>
                        <div>
                            <Label>{t('payments.amount')}</Label>
                            <Input type="number" step="0.01" value={paymentForm.data.amount} onChange={(e) => paymentForm.setData('amount', e.target.value)} />
                            {paymentForm.errors.amount && <p className="mt-1 text-sm text-red-700">{paymentForm.errors.amount}</p>}
                        </div>
                        <div>
                            <Label>{t('payments.date')}</Label>
                            <Input type="date" value={paymentForm.data.payment_date} onChange={(e) => paymentForm.setData('payment_date', e.target.value)} />
                        </div>
                        <div>
                            <Label>{t('payments.mode')}</Label>
                            <select className="min-h-11 w-full rounded-xl border px-3" value={paymentForm.data.payment_mode} onChange={(e) => paymentForm.setData('payment_mode', e.target.value)}>
                                {(modes || ['cash', 'upi', 'bank_transfer', 'cheque', 'other']).map((mode: string) => (
                                    <option key={mode} value={mode}>{t(`mode.${mode}`)}</option>
                                ))}
                            </select>
                        </div>
                        <div>
                            <Label>{t('payments.reference')}</Label>
                            <Input value={paymentForm.data.transaction_reference} onChange={(e) => paymentForm.setData('transaction_reference', e.target.value)} />
                        </div>
                        <div className="md:col-span-2">
                            <Label>{t('payments.notes')}</Label>
                            <Textarea value={paymentForm.data.notes} onChange={(e) => paymentForm.setData('notes', e.target.value)} />
                        </div>
                        <label className="flex items-center gap-2 text-sm md:col-span-2">
                            <input type="checkbox" checked={paymentForm.data.is_advance} onChange={(e) => paymentForm.setData('is_advance', e.target.checked)} />
                            {t('payments.advance')}
                        </label>
                        <Button disabled={paymentForm.processing}>{t('payments.add')}</Button>
                    </form>
                )}
            </Card>
            <Card className="mt-4">
                <div className="mb-3 flex items-center justify-between gap-2">
                    <h2 className="font-semibold">{t('expenses.attachments')}</h2>
                    {auth.permissions.write && (
                        <Button variant={showPhotoForm ? 'outline' : 'default'} onClick={() => setShowPhotoForm((value) => !value)}>
                            {showPhotoForm ? t('common.close') : t('expenses.add_photos')}
                        </Button>
                    )}
                </div>
                {(expense.attachments || []).length === 0 && <p className="mb-3 text-sm text-ink/60">{t('common.empty')}</p>}
                <div className="grid grid-cols-2 gap-3 md:grid-cols-3">
                    {(expense.attachments || []).map((attachment: any) => {
                        const isImage = String(attachment.mime_type || '').startsWith('image/');
                        return (
                            <a key={attachment.id} href={isImage ? `/attachments/${attachment.id}/view` : `/attachments/${attachment.id}`} className="overflow-hidden rounded-xl border border-wine/10 bg-paper" target="_blank" rel="noreferrer">
                                {isImage ? (
                                    <img src={`/attachments/${attachment.id}/view`} alt={attachment.original_name} className="h-32 w-full object-cover" />
                                ) : (
                                    <div className="flex h-32 items-center justify-center px-3 text-center text-sm text-wine">{attachment.original_name}</div>
                                )}
                                <p className="truncate px-2 py-1 text-xs">{attachment.original_name}</p>
                            </a>
                        );
                    })}
                </div>
                {auth.permissions.write && showPhotoForm && (
                    <form className="mt-4 space-y-3" onSubmit={addAttachments}>
                        <FileDropzone
                            files={attachmentForm.data.attachments}
                            onChange={(files) => attachmentForm.setData('attachments', files)}
                            error={attachmentForm.errors.attachments || attachmentForm.errors['attachments.0']}
                        />
                        <Button disabled={attachmentForm.processing || attachmentForm.data.attachments.length === 0}>{t('expenses.add_photos')}</Button>
                    </form>
                )}
            </Card>
            {auth.permissions.write && (
                <Card className="mt-4">
                    <div className="flex items-center justify-between gap-2">
                        <h2 className="font-semibold">{t('common.edit')}</h2>
                        <Button variant={showEditForm ? 'outline' : 'default'} onClick={() => setShowEditForm((value) => !value)}>
                            {showEditForm ? t('common.close') : t('common.edit')}
                        </Button>
                    </div>
                    {showEditForm && (
                        <div className="mt-3">
                            <ExpenseForm
                                type={expense.expense_type}
                                members={members}
                                cashAccounts={cashAccounts}
                                submitLabel={t('common.save')}
                                initial={{
                                    name: expense.name,
                                    amount: expense.total_deal_amount,
                                    expense_date: formatDate(expense.expense_date),
                                    description: expense.description || '',
                                    member_ids: (expense.members || []).map((member: any) => member.id),
                                    from_cash: (expense.cash_allocations || []).length > 0,
                                    cash_account_id: cashAccountId,
                                    allocations,
                                }}
                                onSubmit={(form) => form.put(`/expenses/${expense.id}`, { forceFormData: true, onSuccess: () => setShowEditForm(false) })}
                            />
                            {auth.permissions.delete && (
                                <Button className="mt-3" variant="danger" onClick={() => confirm(t('expenses.confirm_delete')) && router.delete(`/expenses/${expense.id}`)}>{t('common.delete')}</Button>
                            )}
                        </div>
                    )}
                </Card>
            )}
        </AppLayout>
    );
}
