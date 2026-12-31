import { usePage } from '@inertiajs/react';
import type { SharedProps } from '@/types';

export function Flash() {
    const { flash } = usePage<SharedProps>().props;
    if (!flash?.success && !flash?.error) return null;

    return (
        <div className={`mb-4 rounded-xl px-4 py-3 text-sm ${flash.error ? 'bg-red-50 text-red-800' : 'bg-emerald-50 text-emerald-800'}`}>
            {flash.error || flash.success}
        </div>
    );
}
