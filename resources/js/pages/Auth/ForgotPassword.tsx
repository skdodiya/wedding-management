import { Head, useForm } from '@inertiajs/react';
import AuthLayout from '@/layouts/AuthLayout';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { useT } from '@/hooks/useT';

export default function ForgotPassword() {
    const t = useT();
    const form = useForm({ email: '' });

    return (
        <AuthLayout>
            <Head title={t('auth.forgot')} />
            <form className="space-y-4" onSubmit={(e) => { e.preventDefault(); form.post('/forgot-password'); }}>
                <div>
                    <Label>{t('auth.email')}</Label>
                    <Input type="email" value={form.data.email} onChange={(e) => form.setData('email', e.target.value)} />
                </div>
                <Button className="w-full" disabled={form.processing}>{t('auth.send_reset')}</Button>
            </form>
        </AuthLayout>
    );
}
