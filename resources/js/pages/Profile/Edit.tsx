import { Head, useForm } from '@inertiajs/react';
import AppLayout from '@/layouts/AppLayout';
import { Button } from '@/components/ui/button';
import { Card } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { useT } from '@/hooks/useT';

export default function ProfileEdit({ user }: any) {
    const t = useT();
    const form = useForm({ name: user.name, email: user.email, phone: user.phone || '', locale: user.locale || 'en' });
    const password = useForm({ current_password: '', password: '', password_confirmation: '' });

    return (
        <AppLayout title={t('nav.profile')}>
            <Head title={t('nav.profile')} />
            <div className="grid gap-4 lg:grid-cols-2">
                <Card>
                    <form className="space-y-3" onSubmit={(e) => { e.preventDefault(); form.put('/profile'); }}>
                        <div><Label>{t('auth.name')}</Label><Input value={form.data.name} onChange={(e) => form.setData('name', e.target.value)} /></div>
                        <div><Label>{t('auth.email')}</Label><Input value={form.data.email} onChange={(e) => form.setData('email', e.target.value)} /></div>
                        <div><Label>{t('auth.phone')}</Label><Input value={form.data.phone} onChange={(e) => form.setData('phone', e.target.value)} /></div>
                        <div>
                            <Label>{t('common.language')}</Label>
                            <select className="min-h-11 w-full rounded-xl border px-3" value={form.data.locale} onChange={(e) => form.setData('locale', e.target.value)}>
                                <option value="en">{t('common.english')}</option>
                                <option value="gu">{t('common.gujarati')}</option>
                            </select>
                        </div>
                        <Button disabled={form.processing}>{t('common.save')}</Button>
                    </form>
                </Card>
                <Card>
                    <form className="space-y-3" onSubmit={(e) => { e.preventDefault(); password.put('/profile/password'); }}>
                        <div><Label>{t('profile.current_password')}</Label><Input type="password" value={password.data.current_password} onChange={(e) => password.setData('current_password', e.target.value)} /></div>
                        <div><Label>{t('auth.password')}</Label><Input type="password" value={password.data.password} onChange={(e) => password.setData('password', e.target.value)} /></div>
                        <div><Label>{t('auth.confirm_password')}</Label><Input type="password" value={password.data.password_confirmation} onChange={(e) => password.setData('password_confirmation', e.target.value)} /></div>
                        <Button disabled={password.processing}>{t('common.save')}</Button>
                    </form>
                </Card>
            </div>
        </AppLayout>
    );
}
