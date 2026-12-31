import { TextareaHTMLAttributes, forwardRef } from 'react';
import { cn } from '@/lib/utils';

export const Textarea = forwardRef<HTMLTextAreaElement, TextareaHTMLAttributes<HTMLTextAreaElement>>(({ className, ...props }, ref) => (
    <textarea
        ref={ref}
        className={cn('min-h-24 w-full rounded-xl border border-wine/15 bg-white px-3 py-2 text-base text-ink outline-none focus:border-wine', className)}
        {...props}
    />
));
Textarea.displayName = 'Textarea';
