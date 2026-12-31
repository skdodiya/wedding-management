import { InputHTMLAttributes, forwardRef } from 'react';
import { cn } from '@/lib/utils';

export const Input = forwardRef<HTMLInputElement, InputHTMLAttributes<HTMLInputElement>>(({ className, ...props }, ref) => (
    <input
        ref={ref}
        className={cn('min-h-11 w-full rounded-xl border border-wine/15 bg-white px-3 text-base text-ink outline-none focus:border-wine', className)}
        {...props}
    />
));
Input.displayName = 'Input';
