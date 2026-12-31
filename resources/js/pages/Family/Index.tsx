import { Head, router, useForm, usePage } from '@inertiajs/react';
import { useState } from 'react';
import AppLayout from '@/layouts/AppLayout';
import { Button } from '@/components/ui/button';
import { Card } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { useT } from '@/hooks/useT';
import type { SharedProps } from '@/types';

export default function FamilyIndex({ members, roles }: any) {
    const t = useT();
    const { auth } = usePage<SharedProps>().props;
    const [showForm, setShowForm] = useState(false);
    const form = useForm({ name: '', email: '', phone: '', password: '', role: 'member' });

    return (
        <AppLayout title={t('family.title')}>
            <Head title={t('family.title')} />
            {auth.permissions.manage_family && (
                <>
                    <Button className="mb-4 w-full md:hidden" variant={showForm ? 'outline' : 'default'} onClick={() => setShowForm((value) => !value)}>
                        {showForm ? t('common.close') : t('family.add')}
                    </Button>
                    <Card className={`mb-4 ${showForm ? '' : 'hidden md:block'}`}>
                    <form className="grid gap-3 md:grid-cols-2" onSubmit={(e) => { e.preventDefault(); form.post('/family/members', { onSuccess: () => { form.reset(); setShowForm(false); } }); }}>
                        <div><Label>{t('auth.name')}</Label><Input value={form.data.name} onChange={(e) => form.setData('name', e.target.value)} /></div>
                        <div><Label>{t('auth.email')}</Label><Input value={form.data.email} onChange={(e) => form.setData('email', e.target.value)} /></div>
                        <div><Label>{t('auth.phone')}</Label><Input value={form.data.phone} onChange={(e) => form.setData('phone', e.target.value)} /></div>
                        <div><Label>{t('auth.password')}</Label><Input type="password" value={form.data.password} onChange={(e) => form.setData('password', e.target.value)} /></div>
                        <div>
                            <Label>{t('family.role')}</Label>
                            <select className="min-h-11 w-full rounded-xl border px-3" value={form.data.role} onChange={(e) => form.setData('role', e.target.value)}>
                                {roles.filter((role: string) => role !== 'owner').map((role: string) => <option key={role} value={role}>{t(`role.${role}`)}</option>)}
                            </select>
                        </div>
                        <div className="flex items-end"><Button disabled={form.processing}>{t('family.add')}</Button></div>
                    </form>
                    </Card>
                </>
            )}
            <div className="space-y-3">
                {members.map((member: any) => (
                    <Card key={member.id} className="flex flex-col gap-3 md:flex-row md:items-center md:justify-between">
                        <div>
                            <p className="font-semibold">{member.name}</p>
                            <p className="text-sm text-ink/70">{member.phone || member.email} · {t(`role.${member.role}`)}</p>
                        </div>
                        {auth.permissions.manage_family && member.role !== 'owner' && (
                            <div className="flex gap-2">
                                <select className="min-h-11 rounded-xl border px-3" defaultValue={member.role} onChange={(e) => router.put(`/family/members/${member.id}`, { role: e.target.value, is_active: member.is_active })}>
                                    {roles.filter((role: string) => role !== 'owner').map((role: string) => <option key={role} value={role}>{t(`role.${role}`)}</option>)}
                                </select>
                                <Button variant="outline" onClick={() => router.put(`/family/members/${member.id}`, { role: member.role, is_active: !member.is_active })}>
                                    {member.is_active ? t('family.deactivate') : t('family.activate')}
                                </Button>
                            </div>
                        )}
                    </Card>
                ))}
            </div>
        </AppLayout>
    );
}
