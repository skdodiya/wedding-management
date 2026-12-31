import { Head, useForm, usePage } from '@inertiajs/react';
import AppLayout from '@/layouts/AppLayout';
import { Button } from '@/components/ui/button';
import { Card } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Textarea } from '@/components/ui/textarea';
import { useT } from '@/hooks/useT';
import { formatDate } from '@/lib/utils';
import type { SharedProps } from '@/types';

export default function WeddingEdit({ wedding }: any) {
    const t = useT();
    const { auth } = usePage<SharedProps>().props;
    const form = useForm({
        bride_name: wedding.bride_name || '',
        groom_name: wedding.groom_name || '',
        wedding_date: wedding.wedding_date ? formatDate(wedding.wedding_date) : '',
        venue: wedding.venue || '',
        address: wedding.address || '',
        description: wedding.description || '',
        contact_details: wedding.contact_details || '',
        image: null as File | null,
    });

    return (
        <AppLayout title={t('wedding.title')}>
            <Head title={t('wedding.title')} />
            <Card>
                <form className="grid gap-4 md:grid-cols-2" onSubmit={(e) => { e.preventDefault(); form.post('/wedding', { forceFormData: true }); }}>
                    <div><Label>{t('auth.bride_name')}</Label><Input value={form.data.bride_name} onChange={(e) => form.setData('bride_name', e.target.value)} disabled={!auth.permissions.write} /></div>
                    <div><Label>{t('auth.groom_name')}</Label><Input value={form.data.groom_name} onChange={(e) => form.setData('groom_name', e.target.value)} disabled={!auth.permissions.write} /></div>
                    <div><Label>{t('wedding.date')}</Label><Input type="date" value={form.data.wedding_date || ''} onChange={(e) => form.setData('wedding_date', e.target.value)} disabled={!auth.permissions.write} /></div>
                    <div><Label>{t('wedding.venue')}</Label><Input value={form.data.venue || ''} onChange={(e) => form.setData('venue', e.target.value)} disabled={!auth.permissions.write} /></div>
                    <div className="md:col-span-2"><Label>{t('wedding.address')}</Label><Input value={form.data.address || ''} onChange={(e) => form.setData('address', e.target.value)} disabled={!auth.permissions.write} /></div>
                    <div className="md:col-span-2"><Label>{t('wedding.contact')}</Label><Input value={form.data.contact_details || ''} onChange={(e) => form.setData('contact_details', e.target.value)} disabled={!auth.permissions.write} /></div>
                    <div className="md:col-span-2"><Label>{t('wedding.description')}</Label><Textarea value={form.data.description || ''} onChange={(e) => form.setData('description', e.target.value)} disabled={!auth.permissions.write} /></div>
                    <div className="md:col-span-2"><Label>{t('wedding.image')}</Label><Input type="file" accept="image/*" onChange={(e) => form.setData('image', e.target.files?.[0] || null)} disabled={!auth.permissions.write} /></div>
                    {wedding.image_path && <img src="/wedding/image" alt="" className="max-h-56 rounded-xl object-cover md:col-span-2" />}
                    {auth.permissions.write && <Button disabled={form.processing}>{t('common.save')}</Button>}
                </form>
            </Card>
        </AppLayout>
    );
}
