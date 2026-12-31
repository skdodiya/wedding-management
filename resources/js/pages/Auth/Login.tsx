import { Head, Link, useForm } from '@inertiajs/react';
import AuthLayout from '@/layouts/AuthLayout';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { useT } from '@/hooks/useT';

export default function Login() {
    const t = useT();
    const form = useForm({ login: '', password: '', remember: false });

    return (
        <AuthLayout>
            <Head title={t('auth.login')} />
            <form
                className="space-y-4"
                onSubmit={(e) => {
                    e.preventDefault();
                    form.post('/login');
                }}
            >
                <div>
                    <Label>{t('auth.login_id')}</Label>
                    <Input inputMode="tel" autoComplete="username" value={form.data.login} onChange={(e) => form.setData('login', e.target.value)} />
                    {form.errors.login && <p className="mt-1 text-sm text-red-700">{form.errors.login}</p>}
                </div>
                <div>
                    <Label>{t('auth.password')}</Label>
                    <Input type="password" autoComplete="current-password" value={form.data.password} onChange={(e) => form.setData('password', e.target.value)} />
                </div>
                <label className="flex items-center gap-2 text-sm">
                    <input type="checkbox" checked={form.data.remember} onChange={(e) => form.setData('remember', e.target.checked)} />
                    {t('auth.remember')}
                </label>
                <Button className="w-full" disabled={form.processing}>{t('auth.login')}</Button>
                <div className="text-sm">
                    <Link href="/forgot-password" className="text-wine">{t('auth.forgot')}</Link>
                </div>
            </form>
        </AuthLayout>
    );
}
