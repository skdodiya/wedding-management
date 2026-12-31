import { Head, router, useForm, usePage } from '@inertiajs/react';
import { useState } from 'react';
import AppLayout from '@/layouts/AppLayout';
import { Button } from '@/components/ui/button';
import { Card } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Pagination } from '@/components/Pagination';
import { useT } from '@/hooks/useT';
import type { SharedProps } from '@/types';

export default function GuestsIndex({ guests, categories, filters }: any) {
    const t = useT();
    const { auth } = usePage<SharedProps>().props;
    const [editing, setEditing] = useState<any>(null);
    const [showForm, setShowForm] = useState(false);
    const form = useForm({ name: '', invitation_name: '', mobile: '', guest_category_id: '', family_group: '', address: '', notes: '' });
    const importForm = useForm<{ file: File | null }>({ file: null });
    const categoryForm = useForm({ name: '' });

    const startEdit = (guest: any) => {
        setEditing(guest);
        setShowForm(true);
        form.setData({
            name: guest.name, invitation_name: guest.invitation_name, mobile: guest.mobile || '',
            guest_category_id: guest.guest_category_id || '', family_group: guest.family_group || '',
            address: guest.address || '', notes: guest.notes || '',
        });
        window.scrollTo({ top: 0, behavior: 'smooth' });
    };

    const importContacts = async () => {
        const nav = navigator as any;
        if (!nav.contacts?.select) {
            alert(t('guests.contacts_unsupported'));
            return;
        }
        const selected = await nav.contacts.select(['name', 'tel'], { multiple: true });
        const contacts = selected.map((item: any) => ({ name: item.name?.[0] || 'Guest', mobile: item.tel?.[0] || '' }));
        router.post('/guests/import-contacts', { contacts });
    };

    return (
        <AppLayout title={t('guests.title')}>
            <Head title={t('guests.title')} />
            <div className="mb-4 flex flex-col gap-2 md:flex-row">
                <Input placeholder={t('common.search')} defaultValue={filters.search || ''} onKeyDown={(e) => e.key === 'Enter' && router.get('/guests', { search: (e.target as HTMLInputElement).value, category: filters.category })} />
                <select className="min-h-11 rounded-xl border px-3" defaultValue={filters.category || ''} onChange={(e) => router.get('/guests', { search: filters.search, category: e.target.value })}>
                    <option value="">{t('guests.category')}</option>
                    {categories.map((category: any) => <option key={category.id} value={category.id}>{category.name}</option>)}
                </select>
            </div>

            {auth.permissions.write && (
                <>
                    <Button className="mb-4 w-full md:hidden" variant={showForm ? 'outline' : 'default'} onClick={() => { setShowForm((value) => !value); if (showForm) { setEditing(null); form.reset(); } }}>
                        {showForm ? t('common.close') : t('guests.add')}
                    </Button>
                    <Card className={`mb-4 ${showForm ? '' : 'hidden md:block'}`}>
                        <form className="grid gap-3 md:grid-cols-2" onSubmit={(e) => {
                            e.preventDefault();
                            if (editing) form.put(`/guests/${editing.id}`, { onSuccess: () => { form.reset(); setEditing(null); setShowForm(false); } });
                            else form.post('/guests', { onSuccess: () => { form.reset(); setShowForm(false); } });
                        }}>
                            <div><Label>{t('guests.name')}</Label><Input value={form.data.name} onChange={(e) => form.setData('name', e.target.value)} /></div>
                            <div><Label>{t('guests.invitation_name')}</Label><Input value={form.data.invitation_name} onChange={(e) => form.setData('invitation_name', e.target.value)} /></div>
                            <div><Label>{t('guests.mobile')}</Label><Input value={form.data.mobile} onChange={(e) => form.setData('mobile', e.target.value)} /><p className="mt-1 text-xs text-ink/60">{t('guests.mobile_hint')}</p></div>
                            <div>
                                <Label>{t('guests.category')}</Label>
                                <select className="min-h-11 w-full rounded-xl border px-3" value={form.data.guest_category_id} onChange={(e) => form.setData('guest_category_id', e.target.value)}>
                                    <option value=""></option>
                                    {categories.map((category: any) => <option key={category.id} value={category.id}>{category.name}</option>)}
                                </select>
                            </div>
                            <div><Label>{t('guests.group')}</Label><Input value={form.data.family_group} onChange={(e) => form.setData('family_group', e.target.value)} /></div>
                            <div><Label>{t('guests.address')}</Label><Input value={form.data.address} onChange={(e) => form.setData('address', e.target.value)} /></div>
                            <div className="md:col-span-2"><Label>{t('guests.notes')}</Label><Input value={form.data.notes} onChange={(e) => form.setData('notes', e.target.value)} /></div>
                            <div className="md:col-span-2 flex flex-wrap gap-2">
                                <Button disabled={form.processing}>{editing ? t('common.save') : t('guests.add')}</Button>
                                {editing && <Button type="button" variant="outline" onClick={() => { setEditing(null); form.reset(); setShowForm(false); }}>{t('common.cancel')}</Button>}
                            </div>
                        </form>
                    </Card>
                </>
            )}

            {guests.data.length === 0 && <p className="text-sm text-ink/60">{t('common.empty')}</p>}

            <div className="space-y-3 md:hidden">
                {guests.data.map((guest: any) => (
                    <Card key={guest.id}>
                        <p className="font-semibold">{guest.name}</p>
                        <p className="text-sm">{guest.invitation_name}</p>
                        <p className="text-sm text-ink/70">{guest.mobile}</p>
                        {guest.notes && <p className="text-sm text-ink/70">{guest.notes}</p>}
                        <div className="mt-2 flex flex-wrap gap-2">
                            {auth.permissions.write && <Button variant="outline" onClick={() => startEdit(guest)}>{t('common.edit')}</Button>}
                            {auth.permissions.delete && <Button variant="danger" onClick={() => confirm(t('guests.confirm_delete')) && router.delete(`/guests/${guest.id}`)}>{t('common.delete')}</Button>}
                        </div>
                    </Card>
                ))}
            </div>

            <div className="hidden overflow-x-auto rounded-2xl bg-white md:block">
                <table className="w-full text-left text-sm">
                    <thead><tr className="border-b"><th className="p-3">{t('guests.name')}</th><th>{t('guests.invitation_name')}</th><th>{t('guests.mobile')}</th><th>{t('guests.group')}</th><th></th></tr></thead>
                    <tbody>
                        {guests.data.map((guest: any) => (
                            <tr key={guest.id} className="border-b">
                                <td className="p-3">{guest.name}</td>
                                <td>{guest.invitation_name}</td>
                                <td>{guest.mobile}</td>
                                <td>{guest.family_group}</td>
                                <td className="p-3">
                                    {auth.permissions.write && <button className="mr-2 text-wine" onClick={() => startEdit(guest)}>{t('common.edit')}</button>}
                                    {auth.permissions.delete && <button className="text-red-700" onClick={() => confirm(t('guests.confirm_delete')) && router.delete(`/guests/${guest.id}`)}>{t('common.delete')}</button>}
                                </td>
                            </tr>
                        ))}
                    </tbody>
                </table>
            </div>
            <Pagination links={guests.links} />

            {auth.permissions.write && (
                <Card className="mt-4">
                    <form className="flex flex-col gap-2 md:flex-row" onSubmit={(e) => { e.preventDefault(); categoryForm.post('/guest-categories', { onSuccess: () => categoryForm.reset() }); }}>
                        <Input placeholder={t('guests.new_category')} value={categoryForm.data.name} onChange={(e) => categoryForm.setData('name', e.target.value)} />
                        <Button type="submit" variant="outline" disabled={categoryForm.processing}>{t('guests.add_category')}</Button>
                    </form>
                    <div className="mt-4 flex flex-col gap-2">
                        <label className="flex min-h-11 cursor-pointer items-center rounded-xl border border-wine/15 bg-paper px-3 text-sm">
                            <span className="truncate">{importForm.data.file?.name || t('guests.choose_file')}</span>
                            <input className="hidden" type="file" accept=".csv,.txt,.xlsx,.xls" onChange={(e) => importForm.setData('file', e.target.files?.[0] || null)} />
                        </label>
                        <div className="flex flex-wrap gap-2">
                            <Button type="button" variant="outline" onClick={() => importForm.post('/guests/import', { forceFormData: true })}>{t('guests.import')}</Button>
                            <Button type="button" variant="outline" onClick={importContacts}>{t('guests.import_contacts')}</Button>
                        </div>
                    </div>
                </Card>
            )}
        </AppLayout>
    );
}
