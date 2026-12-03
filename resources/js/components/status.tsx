import { Tooltip, TooltipContent, TooltipTrigger } from '@/components/ui/tooltip';
import { cn } from '@/lib/utils';
import type { Health, Status } from '@/types';

export const STATUS_META: Record<Status, { label: string; hint: string; dot: string; badge: string }> = {
    OPEN: {
        label: 'Open',
        hint: 'Needs a look',
        dot: 'bg-status-open',
        badge: 'bg-status-open/10 text-red-700 ring-status-open/25 dark:text-red-300',
    },
    READ: {
        label: 'Read',
        hint: 'Acknowledged',
        dot: 'bg-status-read',
        badge: 'bg-status-read/15 text-amber-800 ring-status-read/30 dark:text-amber-200',
    },
    FIXED: {
        label: 'Fixed',
        hint: 'Fix shipped, verifying',
        dot: 'bg-status-fixed',
        badge: 'bg-status-fixed/12 text-sky-800 ring-status-fixed/30 dark:text-sky-200',
    },
    DONE: {
        label: 'Done',
        hint: 'Verified and closed',
        dot: 'bg-status-done',
        badge: 'bg-status-done/12 text-emerald-800 ring-status-done/30 dark:text-emerald-200',
    },
};

export function StatusBadge({ status, className }: { status: Status; className?: string }) {
    const meta = STATUS_META[status] ?? STATUS_META.OPEN;

    return (
        <span
            className={cn(
                'inline-flex items-center gap-1.5 rounded-md px-1.5 py-0.5 text-[11px] font-medium whitespace-nowrap ring-1 ring-inset',
                meta.badge,
                className,
            )}
        >
            <span className={cn('size-1.5 rounded-full', meta.dot)} />
            {meta.label}
        </span>
    );
}

const HEALTH_META: Record<Health | 'warning', { label: string; dot: string; text: string }> = {
    online: { label: 'Online', dot: 'bg-status-done', text: 'text-emerald-700 dark:text-emerald-300' },
    offline: { label: 'Offline', dot: 'bg-status-open', text: 'text-red-700 dark:text-red-300' },
    disabled: { label: 'Not monitored', dot: 'bg-muted-foreground/40', text: 'text-muted-foreground' },
    warning: { label: 'Open issues', dot: 'bg-status-read', text: 'text-amber-700 dark:text-amber-300' },
};

export function HealthDot({ health, pulse = true, className }: { health: Health | 'warning'; pulse?: boolean; className?: string }) {
    const meta = HEALTH_META[health];

    return (
        <span className={cn('relative inline-flex size-2 shrink-0', className)}>
            {pulse && health === 'offline' && <span className={cn('absolute inline-flex size-full animate-ping rounded-full opacity-60', meta.dot)} />}
            <span className={cn('relative inline-flex size-2 rounded-full', meta.dot)} />
        </span>
    );
}

export function HealthBadge({ health, className }: { health: Health; className?: string }) {
    const meta = HEALTH_META[health];

    return (
        <Tooltip>
            <TooltipTrigger asChild>
                <span className={cn('inline-flex items-center gap-1.5 text-xs font-medium', meta.text, className)}>
                    <HealthDot health={health} />
                    {meta.label}
                </span>
            </TooltipTrigger>
            <TooltipContent>
                {health === 'disabled' ? 'Uptime checks are off for this project' : health === 'offline' ? 'The last checks failed' : 'Answering the uptime checks'}
            </TooltipContent>
        </Tooltip>
    );
}
