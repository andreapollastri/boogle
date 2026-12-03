import { Link } from '@inertiajs/react';
import { ChevronLeftIcon, ChevronRightIcon } from 'lucide-react';

import { buttonVariants } from '@/components/ui/button';
import { number } from '@/lib/format';
import { cn } from '@/lib/utils';
import type { Paginated } from '@/types';

export function Pagination<T>({ page, noun = 'results' }: { page: Paginated<T>; noun?: string }) {
    if (page.total === 0) return null;

    const links = page.links.slice(1, -1);
    const prev = page.links[0];
    const next = page.links[page.links.length - 1];

    return (
        <div className="flex flex-col gap-3 border-t px-4 py-3 text-xs text-muted-foreground sm:flex-row sm:items-center sm:justify-between">
            <span className="tabular-nums">
                {number(page.from)}–{number(page.to)} of {number(page.total)} {noun}
            </span>
            {page.last_page > 1 && (
                <nav className="flex items-center gap-1" aria-label="Pagination">
                    <PageLink url={prev?.url ?? null} label={<ChevronLeftIcon className="size-4" />} aria="Previous page" />
                    {links.map((link, i) =>
                        link.url === null ? (
                            <span key={i} className="px-1.5">
                                …
                            </span>
                        ) : (
                            <PageLink key={i} url={link.url} label={link.label} active={link.active} />
                        ),
                    )}
                    <PageLink url={next?.url ?? null} label={<ChevronRightIcon className="size-4" />} aria="Next page" />
                </nav>
            )}
        </div>
    );
}

function PageLink({ url, label, active = false, aria }: { url: string | null; label: React.ReactNode; active?: boolean; aria?: string }) {
    const classes = cn(buttonVariants({ variant: active ? 'outline' : 'ghost', size: 'icon-sm' }), 'h-8 min-w-8 w-auto px-2 tabular-nums', !url && 'pointer-events-none opacity-40');

    if (!url) {
        return (
            <span className={classes} aria-label={aria}>
                {label}
            </span>
        );
    }

    return (
        <Link href={url} preserveScroll className={classes} aria-label={aria} aria-current={active ? 'page' : undefined}>
            {label}
        </Link>
    );
}
