import { cn } from '@/lib/utils';

/**
 * Boogle's mark: a pixel invader in a rounded square, drawn in the colours of the theme.
 */
export function AppLogoIcon({ className }: { className?: string }) {
    return (
        <svg viewBox="0 0 32 32" aria-hidden="true" className={cn('size-8', className)}>
            <rect width="32" height="32" rx="8" className="fill-foreground" />
            <path
                className="fill-background"
                d="M9 8h2v2H9zM21 8h2v2h-2zM11 10h2v2h-2zM19 10h2v2h-2zM9 12h14v2H9zM7 14h4v2H7zM13 14h6v2h-6zM21 14h4v2h-4zM5 16h22v2H5zM5 18h2v4H5zM9 18h14v2H9zM25 18h2v4h-2zM9 20h2v2H9zM21 20h2v2h-2zM11 22h4v2h-4zM17 22h4v2h-4z"
            />
            <path className="fill-brand" d="M11 14h2v2h-2zM19 14h2v2h-2z" />
        </svg>
    );
}

export function AppLogo({ className, version }: { className?: string; version?: string }) {
    return (
        <span className={cn('inline-flex items-center gap-2.5', className)}>
            <AppLogoIcon className="size-7" />
            <span className="text-[15px] font-semibold tracking-tight">Boogle</span>
            {version && <span className="rounded-full border px-1.5 py-px font-mono text-[10px] text-muted-foreground">v{version}</span>}
        </span>
    );
}
