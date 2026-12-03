import type { ReactNode } from 'react';

import { Label } from '@/components/ui/label';
import { cn } from '@/lib/utils';

export function InputError({ message, className }: { message?: string; className?: string }) {
    if (!message) return null;

    return <p className={cn('text-xs font-medium text-destructive', className)}>{message}</p>;
}

/** A label, the control, a hint and the validation error. */
export function Field({
    id,
    label,
    hint,
    error,
    optional = false,
    children,
    className,
    action,
}: {
    id?: string;
    label: ReactNode;
    hint?: ReactNode;
    error?: string;
    optional?: boolean;
    children: ReactNode;
    className?: string;
    action?: ReactNode;
}) {
    return (
        <div className={cn('grid gap-2', className)}>
            <div className="flex items-center justify-between gap-2">
                <Label htmlFor={id}>
                    {label}
                    {optional && <span className="font-normal text-muted-foreground">(optional)</span>}
                </Label>
                {action}
            </div>
            {children}
            {error ? <InputError message={error} /> : hint && <p className="text-xs text-muted-foreground">{hint}</p>}
        </div>
    );
}
