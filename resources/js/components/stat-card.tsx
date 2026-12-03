import { Link } from '@inertiajs/react';
import type { ReactNode } from 'react';

import { cn } from '@/lib/utils';

export function StatCard({
    label,
    value,
    hint,
    tone = 'default',
    href,
    icon,
}: {
    label: string;
    value: ReactNode;
    hint?: ReactNode;
    tone?: 'default' | 'danger' | 'success' | 'muted';
    href?: string;
    icon?: ReactNode;
}) {
    const body = (
        <>
            <div className="flex items-center justify-between gap-2">
                <p className="text-xs font-medium text-muted-foreground">{label}</p>
                {icon && <span className="text-muted-foreground [&_svg]:size-4">{icon}</span>}
            </div>
            <p
                className={cn(
                    'mt-2 text-2xl font-semibold tracking-tight tabular-nums',
                    tone === 'danger' && 'text-red-600 dark:text-red-400',
                    tone === 'success' && 'text-emerald-600 dark:text-emerald-400',
                    tone === 'muted' && 'text-muted-foreground',
                )}
            >
                {value}
            </p>
            {hint && <p className="mt-1 truncate text-xs text-muted-foreground">{hint}</p>}
        </>
    );

    const classes = 'block rounded-xl border bg-card p-4 shadow-xs transition-colors';

    return href ? (
        <Link href={href} className={cn(classes, 'hover:border-foreground/20 hover:bg-accent/40')}>
            {body}
        </Link>
    ) : (
        <div className={classes}>{body}</div>
    );
}
