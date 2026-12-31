import { Head, Link, useForm, usePage } from '@inertiajs/react';
import { useState } from 'react';
import AppLayout from '@/layouts/AppLayout';
import { Button } from '@/components/ui/button';
import { Card } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Textarea } from '@/components/ui/textarea';
import { useT } from '@/hooks/useT';
import { money } from '@/lib/utils';
import type { SharedProps } from '@/types';

export default function CashIndex({ accounts, members }: any) {
    const t = useT();
    const { auth } = usePage<SharedProps>().props;
    const [showForm, setShowForm] = useState(false);
    const form = useForm({
        giver_name: '',
        giver_user_id: '',
        holder_user_id: auth.user?.id ? String(auth.user.id) : '',
        amount: '',
        received_on: new Date().toISOString().slice(0, 10),
        notes: '',
    });

    return (
        <AppLayout title={t('cash.title')}>
            <Head title={t('cash.title')} />
            {auth.permissions.write && (
                <>
                    <Button className="mb-4 w-full md:hidden" variant={showForm ? 'outline' : 'default'} onClick={() => setShowForm((value) => !value)}>
                        {showForm ? t('common.close') : t('cash.add_account')}
                    </Button>
                    <Card className={`mb-4 ${showForm ? '' : 'hidden md:block'}`}>
                        <h2 className="mb-3 font-semibold">{t('cash.add_account')}</h2>
                        <form className="grid gap-3 md:grid-cols-2" onSubmit={(e) => { e.preventDefault(); form.post('/cash', { onSuccess: () => { form.reset(); setShowForm(false); } }); }}>
                            <div>
                                <Label>{t('cash.giver')}</Label>
                                <Input value={form.data.giver_name} onChange={(e) => form.setData('giver_name', e.target.value)} />
                                {form.errors.giver_name && <p className="mt-1 text-sm text-red-700">{form.errors.giver_name}</p>}
                            </div>
                            <div>
                                <Label>{t('cash.giver_member')}</Label>
                                <select className="min-h-11 w-full rounded-xl border px-3" value={form.data.giver_user_id} onChange={(e) => {
                                    const member = members.find((item: any) => String(item.id) === e.target.value);
                                    form.setData({ ...form.data, giver_user_id: e.target.value, giver_name: member?.name || form.data.giver_name });
                                }}>
                                    <option value="">{t('cash.other_family')}</option>
                                    {members.map((member: any) => <option key={member.id} value={member.id}>{member.name}</option>)}
                                </select>
                            </div>
                            <div>
                                <Label>{t('cash.holder')}</Label>
                                <select className="min-h-11 w-full rounded-xl border px-3" value={form.data.holder_user_id} onChange={(e) => form.setData('holder_user_id', e.target.value)}>
                                    <option value=""></option>
                                    {members.map((member: any) => <option key={member.id} value={member.id}>{member.name}</option>)}
                                </select>
                                {form.errors.holder_user_id && <p className="mt-1 text-sm text-red-700">{form.errors.holder_user_id}</p>}
                            </div>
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
                            <Button disabled={form.processing}>{t('cash.save_account')}</Button>
                        </form>
                    </Card>
                </>
            )}
            <div className="space-y-3">
                {accounts.length === 0 && <p className="text-sm text-ink/60">{t('common.empty')}</p>}
                {accounts.map((account: any) => (
                    <Card key={account.id}>
                        <Link href={`/cash/${account.id}`} className="font-semibold text-wine">{account.giver_name}</Link>
                        <p className="text-sm text-ink/70">{t('cash.holder')}: {account.holder_name}</p>
                        <div className="mt-3 grid grid-cols-3 gap-2 text-sm">
                            <div><p className="text-ink/60">{t('cash.received')}</p><p>{money(account.received)}</p></div>
                            <div><p className="text-ink/60">{t('cash.spent')}</p><p>{money(account.spent)}</p></div>
                            <div><p className="text-ink/60">{t('cash.to_return')}</p><p>{money(account.remaining)}</p></div>
                        </div>
                    </Card>
                ))}
            </div>
        </AppLayout>
    );
}
