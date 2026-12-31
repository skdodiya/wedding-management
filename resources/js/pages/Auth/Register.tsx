import { Head, Link, useForm } from '@inertiajs/react';
import AuthLayout from '@/layouts/AuthLayout';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { useT } from '@/hooks/useT';

export default function Register() {
    const t = useT();
    const form = useForm({
        name: '', email: '', phone: '', password: '', password_confirmation: '',
        family_name: '', bride_name: '', groom_name: '',
    });

    return (
        <AuthLayout>
            <Head title={t('auth.register')} />
            <form className="space-y-3" onSubmit={(e) => { e.preventDefault(); form.post('/register'); }}>
                {(['name', 'email', 'phone', 'family_name', 'bride_name', 'groom_name'] as const).map((field) => (
                    <div key={field}>
                        <Label>{t(field === 'name' ? 'auth.name' : field === 'email' ? 'auth.email' : field === 'phone' ? 'auth.phone' : field === 'family_name' ? 'auth.family_name' : field === 'bride_name' ? 'auth.bride_name' : 'auth.groom_name')}</Label>
                        <Input value={form.data[field]} onChange={(e) => form.setData(field, e.target.value)} />
                    </div>
                ))}
                <div>
                    <Label>{t('auth.password')}</Label>
                    <Input type="password" value={form.data.password} onChange={(e) => form.setData('password', e.target.value)} />
                </div>
                <div>
                    <Label>{t('auth.confirm_password')}</Label>
                    <Input type="password" value={form.data.password_confirmation} onChange={(e) => form.setData('password_confirmation', e.target.value)} />
                </div>
                <Button className="w-full" disabled={form.processing}>{t('auth.register')}</Button>
                <Link href="/login" className="block text-center text-sm text-wine">{t('auth.login')}</Link>
            </form>
        </AuthLayout>
    );
}
