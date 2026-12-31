import { Head, Link, router, usePage } from '@inertiajs/react';
import { Eye } from 'lucide-react';
import { useState } from 'react';
import AppLayout from '@/layouts/AppLayout';
import { Button } from '@/components/ui/button';
import { Card } from '@/components/ui/card';
import { useT } from '@/hooks/useT';
import { copyGuestPhone, fetchRuntimeCard, markGuestSent, openWhatsAppWithCard } from '@/lib/shareInvitation';
import type { SharedProps } from '@/types';

function WhatsAppIcon() {
    return (
        <svg viewBox="0 0 24 24" className="h-5 w-5 fill-current" aria-hidden="true">
            <path d="M12.04 2C6.58 2 2.15 6.4 2.15 11.83c0 1.74.46 3.44 1.34 4.94L2 22l5.38-1.4a10 10 0 0 0 4.66 1.18h.01c5.46 0 9.89-4.4 9.89-9.84C21.94 6.4 17.5 2 12.04 2zm5.76 14.16c-.24.68-1.4 1.3-1.94 1.34-.5.04-1.12.06-1.8-.11-.42-.11-.95-.28-1.64-.56-2.88-1.24-4.76-4.14-4.9-4.33-.14-.19-1.15-1.53-1.15-2.92 0-1.39.73-2.07.99-2.35.26-.28.57-.35.76-.35h.55c.17 0 .41-.07.64.49.24.58.82 2 .89 2.15.07.15.12.32.02.52-.1.19-.15.32-.3.49-.15.17-.31.38-.44.51-.15.15-.3.31-.13.6.17.3.76 1.25 1.63 2.03 1.12 1 2.07 1.31 2.36 1.46.3.15.47.12.64-.07.17-.19.74-.86.94-1.16.2-.3.4-.25.67-.15.28.1 1.75.82 2.05.97.3.15.5.22.57.35.08.12.08.72-.16 1.4z" />
        </svg>
    );
}

export default function Share({ pendingGuests, sentGuests, hasTemplate, defaultMessage }: any) {
    const t = useT();
    const { auth } = usePage<SharedProps>().props;
    const [previewUrl, setPreviewUrl] = useState<string | null>(null);
    const [previewName, setPreviewName] = useState('');
    const [busyId, setBusyId] = useState<number | null>(null);
    const [ready, setReady] = useState<Record<number, File>>({});
    const [notice, setNotice] = useState('');
    const [error, setError] = useState('');

    const messageFor = (guest: any) => `${guest.invitation_name || guest.name}\n${defaultMessage || ''}`.trim();

    const viewCard = async (guest: any) => {
        setError('');
        setBusyId(guest.id);
        try {
            const file = await fetchRuntimeCard(guest.id);
            if (!file) {
                setError(t('invitations.card_failed'));
                return;
            }
            if (previewUrl) {
                URL.revokeObjectURL(previewUrl);
            }
            setPreviewName(guest.invitation_name || guest.name);
            setPreviewUrl(URL.createObjectURL(file));
        } finally {
            setBusyId(null);
        }
    };

    const prepareSend = async (guest: any) => {
        setError('');
        setNotice('');
        setBusyId(guest.id);
        try {
            try {
                const copied = await copyGuestPhone(guest);
                if (copied) {
                    setNotice(t('invitations.number_copied'));
                }
            } catch {
                setNotice('');
            }
            const file = await fetchRuntimeCard(guest.id);
            if (!file) {
                setError(t('invitations.card_failed'));
                return;
            }
            setReady((current) => ({ ...current, [guest.id]: file }));
        } finally {
            setBusyId(null);
        }
    };

    const openReadyWhatsApp = async (guest: any) => {
        const file = ready[guest.id];
        if (!file) {
            return;
        }
        try {
            await openWhatsAppWithCard(guest, file, messageFor(guest));
            const marked = await markGuestSent(guest.id, messageFor(guest));
            if (marked) {
                router.reload({ only: ['pendingGuests', 'sentGuests'] });
            }
        } catch (error) {
            if ((error as DOMException)?.name === 'AbortError') {
                return;
            }
            setError(t('invitations.card_failed'));
        }
    };

    const row = (guest: any, sent: boolean) => (
        <Card key={guest.id} className="space-y-3">
            <div className="flex items-center gap-3">
                <div className="min-w-0 flex-1">
                    <p className="truncate font-semibold">{guest.invitation_name}</p>
                    <p className="truncate text-sm text-ink/70">{guest.name}{guest.mobile ? ` · ${guest.mobile}` : ''}</p>
                </div>
                <button
                    type="button"
                    className="inline-flex h-11 w-11 items-center justify-center rounded-xl border border-wine/15 text-wine disabled:opacity-40"
                    disabled={!hasTemplate || busyId === guest.id}
                    onClick={() => viewCard(guest)}
                    aria-label={t('invitations.view_card')}
                >
                    <Eye className="h-5 w-5" />
                </button>
                {auth.permissions.write && !sent && !ready[guest.id] && (
                    <button
                        type="button"
                        className="inline-flex h-11 w-11 items-center justify-center rounded-xl bg-[#128C7E] text-white disabled:opacity-40"
                        disabled={!hasTemplate || busyId === guest.id}
                        onClick={() => prepareSend(guest)}
                        aria-label={t('invitations.send_whatsapp')}
                    >
                        <WhatsAppIcon />
                    </button>
                )}
            </div>
            {auth.permissions.write && !sent && ready[guest.id] && (
                <Button className="w-full bg-[#128C7E] hover:bg-[#0e6e63]" onClick={() => openReadyWhatsApp(guest)}>
                    {t('invitations.open_whatsapp_now')}
                </Button>
            )}
        </Card>
    );

    return (
        <AppLayout title={t('invitations.share')}>
            <Head title={t('invitations.share')} />
            {!hasTemplate && (
                <Card className="mb-4">
                    <p className="text-sm">{t('invitations.need_template')}</p>
                    <Link href="/templates" className="mt-2 inline-block text-sm text-wine">{t('nav.templates')}</Link>
                </Card>
            )}
            <p className="mb-4 text-sm text-ink/70">{t('invitations.need_name_for_share')}</p>
            {notice && <p className="mb-3 text-sm text-ink/70">{notice}</p>}
            {error && <p className="mb-3 text-sm text-red-700">{error}</p>}
            {busyId && <p className="mb-3 text-sm text-ink/70">{t('invitations.preparing_card')}</p>}

            <h2 className="mb-3 font-semibold">{t('invitations.pending_list')}</h2>
            <div className="space-y-3">
                {pendingGuests.length === 0 && <p className="text-sm text-ink/60">{t('common.empty')}</p>}
                {pendingGuests.map((guest: any) => row(guest, false))}
            </div>

            <h2 className="mt-6 mb-3 font-semibold">{t('invitations.sent_list')}</h2>
            <div className="space-y-3">
                {sentGuests.length === 0 && <p className="text-sm text-ink/60">{t('common.empty')}</p>}
                {sentGuests.map((guest: any) => row(guest, true))}
            </div>

            {previewUrl && (
                <div className="fixed inset-0 z-40 flex items-center justify-center bg-ink/60 p-4" onClick={() => setPreviewUrl(null)}>
                    <div className="max-h-[90dvh] w-full max-w-md overflow-auto rounded-2xl bg-white p-3" onClick={(e) => e.stopPropagation()}>
                        <p className="mb-2 text-sm font-semibold">{previewName}</p>
                        <img src={previewUrl} alt="" className="w-full rounded-xl" />
                        <Button className="mt-3 w-full" variant="outline" onClick={() => setPreviewUrl(null)}>{t('common.back')}</Button>
                    </div>
                </div>
            )}
        </AppLayout>
    );
}
