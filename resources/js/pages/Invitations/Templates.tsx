import { Head, Link, router, useForm, usePage } from '@inertiajs/react';
import AppLayout from '@/layouts/AppLayout';
import { Button } from '@/components/ui/button';
import { Card } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { useT } from '@/hooks/useT';
import type { SharedProps } from '@/types';

export default function Templates({ templates }: any) {
    const t = useT();
    const { auth } = usePage<SharedProps>().props;
    const form = useForm<{ name: string; image: File | null }>({ name: '', image: null });

    return (
        <AppLayout title={t('invitations.templates')}>
            <Head title={t('invitations.templates')} />
            {auth.permissions.write && (
                <Card className="mb-4">
                    <form className="grid gap-3 md:grid-cols-3" onSubmit={(e) => { e.preventDefault(); form.post('/templates', { forceFormData: true }); }}>
                        <div><Label>{t('invitations.template_name')}</Label><Input value={form.data.name} onChange={(e) => form.setData('name', e.target.value)} /></div>
                        <div><Label>{t('invitations.upload')}</Label><Input type="file" accept="image/*" onChange={(e) => form.setData('image', e.target.files?.[0] || null)} /></div>
                        <div className="flex items-end"><Button disabled={form.processing}>{t('common.save')}</Button></div>
                    </form>
                </Card>
            )}
            <div className="grid gap-4 md:grid-cols-2">
                {templates.map((template: any) => (
                    <Card key={template.id}>
                        <img src={`/templates/${template.id}/image`} alt="" className="mb-3 max-h-64 w-full rounded-xl object-contain" />
                        <p className="font-semibold">{template.name}</p>
                        <div className="flex flex-wrap gap-3">
                            <Link href={`/templates/${template.id}/edit`} className="text-sm text-wine">{t('invitations.configure')}</Link>
                            {auth.permissions.delete && <button className="text-sm text-red-700" onClick={() => confirm(t('invitations.confirm_delete_template')) && router.delete(`/templates/${template.id}`)}>{t('common.delete')}</button>}
                        </div>
                    </Card>
                ))}
            </div>
        </AppLayout>
    );
}
