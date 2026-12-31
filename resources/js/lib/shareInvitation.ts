import { csrfToken } from '@/lib/utils';

export type ShareGuest = {
    id: number;
    name: string;
    invitation_name?: string | null;
    mobile?: string | null;
    mobile_normalized?: string | null;
};

export function whatsappPhone(guest: ShareGuest) {
    const digits = String(guest.mobile_normalized || guest.mobile || '').replace(/\D+/g, '');

    if (!digits) {
        return '';
    }

    if (digits.length > 10) {
        return digits;
    }

    return `91${digits.slice(-10)}`;
}

export function whatsappShareUrl(guest: ShareGuest, text: string) {
    const phone = whatsappPhone(guest);

    if (!phone) {
        return `https://wa.me/?text=${encodeURIComponent(text)}`;
    }

    return `https://wa.me/${phone}?text=${encodeURIComponent(text)}`;
}

export async function copyGuestPhone(guest: ShareGuest) {
    const phone = whatsappPhone(guest);

    if (!phone || !navigator.clipboard?.writeText) {
        return false;
    }

    await navigator.clipboard.writeText(phone);

    return true;
}

export async function fetchRuntimeCard(guestId: number) {
    const response = await fetch(`/guests/${guestId}/card`, { credentials: 'same-origin' });

    if (!response.ok) {
        return null;
    }

    const blob = await response.blob();

    return new File([blob], `invitation-${guestId}.png`, { type: blob.type || 'image/png' });
}

export function openWhatsAppChat(guest: ShareGuest, text: string) {
    const link = document.createElement('a');
    link.href = whatsappShareUrl(guest, text);
    link.target = '_blank';
    link.rel = 'noopener noreferrer';
    document.body.appendChild(link);
    link.click();
    link.remove();
}

export async function openWhatsAppWithCard(guest: ShareGuest, file: File, text: string) {
    if (typeof navigator.share === 'function') {
        const payload = {
            title: guest.invitation_name || guest.name,
            text,
            files: [file],
        };

        if (typeof navigator.canShare !== 'function' || navigator.canShare(payload)) {
            try {
                await navigator.share(payload);

                return;
            } catch (error) {
                if ((error as DOMException)?.name === 'AbortError') {
                    throw error;
                }
            }
        }
    }

    openWhatsAppChat(guest, text);
}

export async function markGuestSent(guestId: number, message: string) {
    const response = await fetch(`/share/guests/${guestId}/sent`, {
        method: 'POST',
        credentials: 'same-origin',
        headers: {
            'Content-Type': 'application/json',
            Accept: 'application/json',
            'X-Requested-With': 'XMLHttpRequest',
            'X-XSRF-TOKEN': csrfToken(),
        },
        body: JSON.stringify({ message }),
    });

    return response.ok;
}
