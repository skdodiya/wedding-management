import { Head, Link, router, useForm, usePage } from '@inertiajs/react';
import { Eye } from 'lucide-react';
import { FormEvent, useState } from 'react';
import AppLayout from '@/layouts/AppLayout';
import { Button } from '@/components/ui/button';
import { Card } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Pagination } from '@/components/Pagination';
import { useT } from '@/hooks/useT';
import { csrfToken } from '@/lib/utils';
import { fetchRuntimeCard } from '@/lib/shareInvitation';
import type { SharedProps } from '@/types';

export default function InvitationsIndex({ guests, hasTemplate, filters }: any) {
    const t = useT();
    const { auth } = usePage<SharedProps>().props;
    const form = useForm({ name: '', mobile: '' });
    const [names, setNames] = useState<Record<number, string>>({});
    const [previewUrl, setPreviewUrl] = useState<string | null>(null);
    const [previewName, setPreviewName] = useState('');
    const [busyId, setBusyId] = useState<number | null>(null);
    const [error, setError] = useState('');

    const saveName = (guest: any) => {
        const invitationName = (names[guest.id] ?? guest.invitation_name ?? '').trim();
        if (!invitationName || invitationName === guest.invitation_name) {
            return;
        }
        router.put(`/invitations/guests/${guest.id}/name`, { invitation_name: invitationName });
    };

    const viewCard = async (guest: any) => {
        const invitationName = (names[guest.id] ?? guest.invitation_name ?? '').trim();
        setError('');
        setBusyId(guest.id);
        try {
            if (invitationName && invitationName !== guest.invitation_name) {
                const saved = await fetch(`/invitations/guests/${guest.id}/name`, {
                    method: 'PUT',
                    credentials: 'same-origin',
                    headers: {
                        'Content-Type': 'application/json',
                        Accept: 'application/json',
                        'X-Requested-With': 'XMLHttpRequest',
                        'X-XSRF-TOKEN': csrfToken(),
                    },
                    body: JSON.stringify({ invitation_name: invitationName }),
                });
                if (!saved.ok) {
                    setError(t('invitations.card_failed'));
                    return;
                }
            }
            const file = await fetchRuntimeCard(guest.id);
            if (!file) {
                setError(t('invitations.card_failed'));
                return;
            }
            if (previewUrl) {
                URL.revokeObjectURL(previewUrl);
            }
            setPreviewName(names[guest.id] ?? guest.invitation_name ?? guest.name);
            setPreviewUrl(URL.createObjectURL(file));
        } finally {
            setBusyId(null);
        }
    };

    const addContact = (event: FormEvent) => {
        event.preventDefault();
        form.post('/invitations/contacts', { onSuccess: () => form.reset() });
    };

    return (
        <AppLayout title={t('nav.invitations')}>
            <Head title={t('nav.invitations')} />
            {!hasTemplate && (
                <Card className="mb-4">
                    <p className="text-sm">{t('invitations.need_template')}</p>
                    <Link href="/templates" className="mt-2 inline-block text-sm text-wine">{t('nav.templates')}</Link>
                </Card>
            )}
            {auth.permissions.write && (
                <Card className="mb-4">
                    <form className="grid gap-3 md:grid-cols-[1fr_1fr_auto]" onSubmit={addContact}>
                        <div>
                            <Label>{t('guests.name')}</Label>
                            <Input value={form.data.name} onChange={(e) => form.setData('name', e.target.value)} />
                        </div>
                        <div>
                            <Label>{t('guests.mobile')}</Label>
                            <Input value={form.data.mobile} onChange={(e) => form.setData('mobile', e.target.value)} />
                        </div>
                        <div className="flex items-end">
                            <Button disabled={form.processing}>{t('invitations.add_contact')}</Button>
                        </div>
                    </form>
                </Card>
            )}
            <Input className="mb-4" placeholder={t('common.search')} defaultValue={filters?.search || ''} onKeyDown={(e) => e.key === 'Enter' && router.get('/invitations', { search: (e.target as HTMLInputElement).value })} />
            {error && <p className="mb-3 text-sm text-red-700">{error}</p>}
            <div className="space-y-3">
                {guests.data.length === 0 && <p className="text-sm text-ink/60">{t('common.empty')}</p>}
                {guests.data.map((guest: any) => {
                    const invitationName = names[guest.id] ?? guest.invitation_name ?? '';
                    return (
                        <Card key={guest.id} className="flex items-center gap-3">
                            <div className="min-w-0 flex-1">
                                <p className="truncate text-sm text-ink/70">{guest.name}{guest.mobile ? ` · ${guest.mobile}` : ''}</p>
                                <Input
                                    className="mt-2"
                                    value={invitationName}
                                    placeholder={t('guests.invitation_name')}
                                    disabled={!auth.permissions.write}
                                    onChange={(e) => setNames({ ...names, [guest.id]: e.target.value })}
                                    onBlur={() => saveName(guest)}
                                />
                            </div>
                            <button
                                type="button"
                                className="inline-flex h-11 w-11 items-center justify-center rounded-xl border border-wine/15 text-wine disabled:opacity-40"
                                disabled={!invitationName.trim() || !hasTemplate || busyId === guest.id}
                                onClick={() => viewCard({ ...guest, invitation_name: invitationName })}
                                aria-label={t('invitations.view_card')}
                            >
                                <Eye className="h-5 w-5" />
                            </button>
                        </Card>
                    );
                })}
            </div>
            <Pagination links={guests.links} />
            {previewUrl && (
                <div className="fixed inset-0 z-[60] flex items-center justify-center bg-ink/60 p-4" onClick={() => setPreviewUrl(null)}>
                    <div className="max-h-[90dvh] w-full max-w-md overflow-auto rounded-2xl bg-white p-3" onClick={(e) => e.stopPropagation()}>
                        <p className="mb-2 text-sm font-semibold">{previewName}</p>
                        <img src={previewUrl} alt="" className="w-full rounded-xl" />
                        <Button className="mt-3 w-full" variant="outline" onClick={() => setPreviewUrl(null)}>{t('common.back')}</Button>
                    </div>
                </div>
            )}
            {busyId && <p className="mt-3 text-sm text-ink/70">{t('invitations.preparing_card')}</p>}
        </AppLayout>
    );
}
