import { Head, useForm } from '@inertiajs/react';
import AuthLayout from '@/layouts/AuthLayout';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { useT } from '@/hooks/useT';

export default function ResetPassword({ email, token }: { email: string; token: string }) {
    const t = useT();
    const form = useForm({ token, email, password: '', password_confirmation: '' });

    return (
        <AuthLayout>
            <Head title={t('auth.reset')} />
            <form className="space-y-4" onSubmit={(e) => { e.preventDefault(); form.post('/reset-password'); }}>
                <div>
                    <Label>{t('auth.email')}</Label>
                    <Input type="email" value={form.data.email} onChange={(e) => form.setData('email', e.target.value)} />
                </div>
                <div>
                    <Label>{t('auth.password')}</Label>
                    <Input type="password" value={form.data.password} onChange={(e) => form.setData('password', e.target.value)} />
                </div>
                <div>
                    <Label>{t('auth.confirm_password')}</Label>
                    <Input type="password" value={form.data.password_confirmation} onChange={(e) => form.setData('password_confirmation', e.target.value)} />
                </div>
                <Button className="w-full" disabled={form.processing}>{t('auth.reset')}</Button>
            </form>
        </AuthLayout>
    );
}
