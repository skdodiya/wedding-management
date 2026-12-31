import { cva, type VariantProps } from 'class-variance-authority';
import { Slot } from '@radix-ui/react-slot';
import { ButtonHTMLAttributes, forwardRef } from 'react';
import { cn } from '@/lib/utils';

const buttonVariants = cva(
    'inline-flex items-center justify-center gap-2 rounded-xl text-sm font-semibold transition disabled:opacity-50 min-h-11 px-4',
    {
        variants: {
            variant: {
                default: 'bg-wine text-white hover:bg-wine-dark',
                outline: 'border border-wine/20 bg-white text-ink hover:bg-paper',
                ghost: 'text-ink hover:bg-white/70',
                danger: 'bg-red-700 text-white hover:bg-red-800',
            },
        },
        defaultVariants: { variant: 'default' },
    },
);

export const Button = forwardRef<HTMLButtonElement, ButtonHTMLAttributes<HTMLButtonElement> & VariantProps<typeof buttonVariants> & { asChild?: boolean }>(
    ({ className, variant, asChild, ...props }, ref) => {
        const Comp = asChild ? Slot : 'button';
        return <Comp ref={ref} className={cn(buttonVariants({ variant }), className)} {...props} />;
    },
);
Button.displayName = 'Button';
