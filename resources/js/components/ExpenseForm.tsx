import { useForm } from '@inertiajs/react';
import { FormEvent } from 'react';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Textarea } from '@/components/ui/textarea';
import { FileDropzone } from '@/components/FileDropzone';
import { useT } from '@/hooks/useT';
import { money } from '@/lib/utils';

type Receipt = { id: number; amount: string; received_on: string; remaining: string };
type CashAccount = { id: number; giver_name: string; holder_name?: string | null; receipts: Receipt[] };
type Member = { id: number; name: string };

type ExpenseFormProps = {
    type: 'general' | 'member';
    members: Member[];
    cashAccounts: CashAccount[];
    submitLabel: string;
    showPaymentFields?: boolean;
    initial?: {
        name?: string;
        amount?: string;
        expense_date?: string;
        description?: string;
        member_ids?: number[];
        from_cash?: boolean;
        cash_account_id?: string | number;
        allocations?: Record<number, string>;
    };
    onSubmit: (form: ReturnType<typeof useForm>) => void;
};

export function ExpenseForm({ type, members, cashAccounts, submitLabel, showPaymentFields = false, initial, onSubmit }: ExpenseFormProps) {
    const t = useT();
    const form = useForm({
        name: initial?.name || '',
        expense_type: type,
        amount: initial?.amount || '',
        expense_date: initial?.expense_date || new Date().toISOString().slice(0, 10),
        description: initial?.description || '',
        member_ids: initial?.member_ids || ([] as number[]),
        from_cash: initial?.from_cash || false,
        cash_account_id: initial?.cash_account_id ? String(initial.cash_account_id) : '',
        allocations: initial?.allocations || ({} as Record<number, string>),
        attachments: [] as File[],
        paid_now: '',
        payment_mode: 'cash',
        is_advance: true,
    });

    const selectedAccount = cashAccounts.find((account) => String(account.id) === String(form.data.cash_account_id));
    const remainingPreview = Number(form.data.amount || 0) - Number(form.data.paid_now || 0);

    const toggleMember = (id: number) => {
        const selected = form.data.member_ids.includes(id)
            ? form.data.member_ids.filter((memberId) => memberId !== id)
            : [...form.data.member_ids, id];
        form.setData('member_ids', selected);
    };

    const submit = (event: FormEvent) => {
        event.preventDefault();
        form.transform((data) => ({
            ...data,
            allocations: Object.entries(data.allocations)
                .filter(([, amount]) => Number(amount) > 0)
                .map(([cash_receipt_id, amount]) => ({ cash_receipt_id: Number(cash_receipt_id), amount })),
        }));
        onSubmit(form);
    };

    return (
        <form className="grid gap-3 md:grid-cols-2" onSubmit={submit}>
            <div>
                <Label>{t('expenses.date')}</Label>
                <Input type="date" value={form.data.expense_date} onChange={(e) => form.setData('expense_date', e.target.value)} />
                {form.errors.expense_date && <p className="mt-1 text-sm text-red-700">{form.errors.expense_date}</p>}
            </div>
            <div>
                <Label>{t('expenses.name')}</Label>
                <Input value={form.data.name} onChange={(e) => form.setData('name', e.target.value)} />
                {form.errors.name && <p className="mt-1 text-sm text-red-700">{form.errors.name}</p>}
            </div>
            <div>
                <Label>{t('expenses.deal')}</Label>
                <Input type="number" step="0.01" value={form.data.amount} onChange={(e) => form.setData('amount', e.target.value)} />
                {form.errors.amount && <p className="mt-1 text-sm text-red-700">{form.errors.amount}</p>}
            </div>
            {showPaymentFields && (
                <>
                    <div>
                        <Label>{t('expenses.paid_now')}</Label>
                        <Input type="number" step="0.01" value={form.data.paid_now} onChange={(e) => form.setData('paid_now', e.target.value)} />
                        {form.errors.paid_now && <p className="mt-1 text-sm text-red-700">{form.errors.paid_now}</p>}
                    </div>
                    {Number(form.data.paid_now) > 0 && (
                        <>
                            <div>
                                <Label>{t('payments.mode')}</Label>
                                <select className="min-h-11 w-full rounded-xl border px-3" value={form.data.payment_mode} onChange={(e) => form.setData('payment_mode', e.target.value)}>
                                    {['cash', 'upi', 'bank_transfer', 'cheque', 'other'].map((mode) => (
                                        <option key={mode} value={mode}>{t(`mode.${mode}`)}</option>
                                    ))}
                                </select>
                                {form.errors.payment_mode && <p className="mt-1 text-sm text-red-700">{form.errors.payment_mode}</p>}
                            </div>
                            <label className="flex items-center gap-2 text-sm">
                                <input type="checkbox" checked={form.data.is_advance} onChange={(e) => form.setData('is_advance', e.target.checked)} />
                                {t('payments.advance')}
                            </label>
                            <p className="text-sm text-ink/70 md:col-span-2">
                                {t('expenses.remaining')}: {money(Math.max(remainingPreview, 0))}
                            </p>
                        </>
                    )}
                </>
            )}
            {type === 'member' && (
                <div className="md:col-span-2">
                    <Label>{t('expenses.members')}</Label>
                    <div className="mt-2 grid gap-2 sm:grid-cols-2">
                        {members.map((member) => (
                            <label key={member.id} className="flex min-h-11 items-center gap-2 rounded-xl border px-3 text-sm">
                                <input type="checkbox" checked={form.data.member_ids.includes(member.id)} onChange={() => toggleMember(member.id)} />
                                {member.name}
                            </label>
                        ))}
                    </div>
                    {form.errors.member_ids && <p className="mt-1 text-sm text-red-700">{form.errors.member_ids}</p>}
                </div>
            )}
            <div className="md:col-span-2">
                <Label>{t('expenses.description')}</Label>
                <Textarea value={form.data.description} onChange={(e) => form.setData('description', e.target.value)} />
            </div>
            <div className="md:col-span-2">
                <Label>{t('expenses.attachments')}</Label>
                <FileDropzone
                    files={form.data.attachments}
                    onChange={(files) => form.setData('attachments', files)}
                    error={form.errors.attachments || form.errors['attachments.0']}
                />
            </div>
            <label className="flex items-center gap-2 text-sm md:col-span-2">
                <input type="checkbox" checked={form.data.from_cash} onChange={(e) => form.setData('from_cash', e.target.checked)} />
                {t('expenses.from_cash')}
            </label>
            {form.data.from_cash && (
                <div className="md:col-span-2 space-y-3 rounded-xl bg-paper p-3">
                    <div>
                        <Label>{t('cash.account')}</Label>
                        <select className="min-h-11 w-full rounded-xl border px-3" value={form.data.cash_account_id} onChange={(e) => form.setData('cash_account_id', e.target.value)}>
                            <option value="">{t('cash.choose_account')}</option>
                            {cashAccounts.map((account) => (
                                <option key={account.id} value={account.id}>
                                    {account.giver_name} → {account.holder_name}
                                </option>
                            ))}
                        </select>
                        {form.errors.cash_account_id && <p className="mt-1 text-sm text-red-700">{form.errors.cash_account_id}</p>}
                    </div>
                    {selectedAccount?.receipts.map((receipt) => (
                        <div key={receipt.id} className="grid gap-2 md:grid-cols-2">
                            <p className="text-sm">
                                {receipt.received_on}: {money(receipt.amount)} · {t('cash.remaining')} {money(receipt.remaining)}
                            </p>
                            <Input
                                type="number"
                                step="0.01"
                                placeholder={t('cash.spent_from_receipt')}
                                value={form.data.allocations[receipt.id] || ''}
                                onChange={(e) => form.setData('allocations', { ...form.data.allocations, [receipt.id]: e.target.value })}
                            />
                        </div>
                    ))}
                    {form.errors.allocations && <p className="text-sm text-red-700">{form.errors.allocations}</p>}
                </div>
            )}
            <Button disabled={form.processing}>{submitLabel}</Button>
        </form>
    );
}
