import { Head, useForm } from '@inertiajs/react';
import AppLayout from '@/layouts/AppLayout';
import { Button } from '@/components/ui/button';
import { Card } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { useT } from '@/hooks/useT';

export default function TemplateEdit({ template }: any) {
    const t = useT();
    const form = useForm({
        name: template.name,
        text_x: template.text_x,
        text_y: template.text_y,
        text_width: template.text_width,
        text_height: template.text_height,
        font_family: template.font_family,
        font_size: template.font_size,
        font_color: template.font_color,
        text_align: template.text_align,
        is_active: template.is_active,
    });

    const fields = [
        ['name', 'invitations.template_name'],
        ['text_x', 'invitations.text_x'],
        ['text_y', 'invitations.text_y'],
        ['text_width', 'invitations.text_width'],
        ['text_height', 'invitations.text_height'],
        ['font_size', 'invitations.font_size'],
        ['font_color', 'invitations.font_color'],
    ] as const;

    return (
        <AppLayout title={t('invitations.configure')}>
            <Head title={t('invitations.configure')} />
            <div className="grid gap-4 lg:grid-cols-2">
                <Card className="relative overflow-hidden">
                    <img src={`/templates/${template.id}/image`} alt="" className="w-full" />
                    <div
                        className="absolute border-2 border-wine/70 bg-white/20"
                        style={{
                            left: `${(form.data.text_x / template.image_width) * 100}%`,
                            top: `${(form.data.text_y / template.image_height) * 100}%`,
                            width: `${(form.data.text_width / template.image_width) * 100}%`,
                            height: `${(form.data.text_height / template.image_height) * 100}%`,
                            color: form.data.font_color,
                            fontSize: Math.max(12, form.data.font_size / 3),
                            textAlign: form.data.text_align as any,
                            fontFamily: 'Noto Sans Gujarati, sans-serif',
                        }}
                    >
                        શ્રી રમેશભાઈ પટેલ તથા પરિવાર
                    </div>
                </Card>
                <Card>
                    <form className="grid gap-3" onSubmit={(e) => { e.preventDefault(); form.put(`/templates/${template.id}`); }}>
                        {fields.map(([field, label]) => (
                            <div key={field}>
                                <Label>{t(label)}</Label>
                                <Input value={(form.data as any)[field]} onChange={(e) => form.setData(field as any, field === 'name' || field === 'font_color' ? e.target.value : Number(e.target.value))} />
                            </div>
                        ))}
                        <div>
                            <Label>{t('invitations.text_align')}</Label>
                            <select className="min-h-11 w-full rounded-xl border px-3" value={form.data.text_align} onChange={(e) => form.setData('text_align', e.target.value)}>
                                <option value="left">{t('invitations.align_left')}</option>
                                <option value="center">{t('invitations.align_center')}</option>
                                <option value="right">{t('invitations.align_right')}</option>
                            </select>
                        </div>
                        <Button disabled={form.processing}>{t('common.save')}</Button>
                    </form>
                </Card>
            </div>
        </AppLayout>
    );
}
