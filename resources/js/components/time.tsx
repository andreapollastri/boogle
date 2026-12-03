import { useEffect, useState } from 'react';

import { Tooltip, TooltipContent, TooltipTrigger } from '@/components/ui/tooltip';
import { formatDateTime, timeAgo, timeAgoShort } from '@/lib/format';
import { cn } from '@/lib/utils';

let ticking: number | null = null;
const subscribers = new Set<(now: number) => void>();

/** One timer for the whole page: every relative date moves on once a minute. */
function useNow(): number {
    const [now, setNow] = useState(() => Date.now());

    useEffect(() => {
        subscribers.add(setNow);
        if (ticking === null) {
            ticking = window.setInterval(() => subscribers.forEach((fn) => fn(Date.now())), 30_000);
        }

        return () => {
            subscribers.delete(setNow);
            if (subscribers.size === 0 && ticking !== null) {
                window.clearInterval(ticking);
                ticking = null;
            }
        };
    }, []);

    return now;
}

/** "3 hours ago", with the date and time (in the browser's time zone) on hover. */
export function TimeAgo({ value, short = false, className }: { value: string | null | undefined; short?: boolean; className?: string }) {
    const now = useNow();

    if (!value) {
        return <span className={cn('text-muted-foreground', className)}>—</span>;
    }

    return (
        <Tooltip>
            <TooltipTrigger asChild>
                <time dateTime={value} className={cn('tabular-nums', className)}>
                    {short ? timeAgoShort(value, now) : timeAgo(value, now)}
                </time>
            </TooltipTrigger>
            <TooltipContent>{formatDateTime(value)}</TooltipContent>
        </Tooltip>
    );
}
