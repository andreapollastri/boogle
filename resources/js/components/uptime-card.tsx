import { Link } from '@inertiajs/react';
import { ActivityIcon } from 'lucide-react';
import { lazy, Suspense } from 'react';
import { route } from 'ziggy-js';

import { EmptyState } from '@/components/page-header';
import { TimeAgo } from '@/components/time';
import { Card, CardAction, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';
import { Skeleton } from '@/components/ui/skeleton';
import { Tooltip, TooltipContent, TooltipTrigger } from '@/components/ui/tooltip';
import type { Bucket } from '@/components/uptime-chart';
import { formatDay, formatDuration, percent } from '@/lib/format';
import { cn } from '@/lib/utils';

const UptimeChart = lazy(() => import('@/components/uptime-chart'));

export interface Uptime {
    enabled: boolean;
    status: 'online' | 'offline' | 'disabled';
    ping_url: string | null;
    uptime_30d: number | null;
    avg_ms_30d: number | null;
    incidents_30d: number;
    last_outage_at: string | null;
    current_outage: { id: string; issue_code: string | null; since: string } | null;
    last_check: { at: string; success: boolean; ms: number; status: number | null } | null;
    days: { date: string; checks: number; uptime: number | null; avg_ms: number | null }[];
    buckets: Bucket[];
}

function dayColor(d: Uptime['days'][number]) {
    if (d.checks === 0) return 'bg-muted';
    if (d.uptime === null || d.uptime < 90) return 'bg-status-open';
    if (d.uptime < 99) return 'bg-orange-400';
    if (d.uptime < 99.9) return 'bg-status-read';

    return 'bg-status-done';
}

export function UptimeCard({ uptime, projectId, canManage }: { uptime: Uptime; projectId: string; canManage: boolean }) {
    return (
        <Card className="gap-5">
            <CardHeader>
                <CardTitle className="text-sm">Uptime</CardTitle>
                <CardDescription className="truncate text-xs">
                    One request a minute{uptime.ping_url && <span className="font-mono"> · {uptime.ping_url}</span>}
                </CardDescription>
                {uptime.enabled && (
                    <CardAction className="text-right text-xs text-muted-foreground">
                        {uptime.incidents_30d} {uptime.incidents_30d === 1 ? 'incident' : 'incidents'} in 30 days
                        <br />
                        Last outage: {uptime.last_outage_at ? <TimeAgo value={uptime.last_outage_at} className="font-medium text-foreground" /> : 'never'}
                    </CardAction>
                )}
            </CardHeader>
            <CardContent>
                {!uptime.enabled ? (
                    <EmptyState
                        icon={<ActivityIcon />}
                        title="Uptime checks are off"
                        description="Turn them on to know when the app stops answering."
                        action={
                            canManage ? (
                                <Link href={route('panel.projects.edit', projectId)} className="text-sm font-medium underline-offset-4 hover:underline">
                                    Turn them on in Settings →
                                </Link>
                            ) : undefined
                        }
                        className="rounded-lg border border-dashed py-10"
                    />
                ) : (
                    <div className="space-y-6">
                        {uptime.current_outage && (
                            <Link
                                href={route('panel.projects.exceptions.show', [projectId, uptime.current_outage.id])}
                                className="flex items-center gap-3 rounded-lg border border-status-open/40 bg-status-open/5 px-4 py-3 text-sm hover:bg-status-open/10"
                            >
                                <span className="relative flex size-2.5">
                                    <span className="absolute inline-flex size-full animate-ping rounded-full bg-status-open opacity-60" />
                                    <span className="relative inline-flex size-2.5 rounded-full bg-status-open" />
                                </span>
                                <span className="flex-1">
                                    <span className="font-medium text-red-700 dark:text-red-300">Offline for {formatDuration(uptime.current_outage.since)}</span>
                                    <span className="text-muted-foreground"> · {uptime.current_outage.issue_code}</span>
                                </span>
                                <span className="text-xs text-muted-foreground">Open the outage →</span>
                            </Link>
                        )}

                        <div>
                            <div className="mb-2 flex items-center justify-between text-xs">
                                <span className="font-medium">Last 30 days</span>
                                <span className="font-semibold tabular-nums">{percent(uptime.uptime_30d)} uptime</span>
                            </div>
                            <div className="flex gap-[3px]">
                                {uptime.days.map((d) => (
                                    <Tooltip key={d.date}>
                                        <TooltipTrigger asChild>
                                            <div className={cn('h-9 flex-1 rounded-[3px] transition-opacity hover:opacity-70', dayColor(d))} />
                                        </TooltipTrigger>
                                        <TooltipContent>
                                            <span className="font-medium">{formatDay(d.date)}</span>
                                            <br />
                                            {d.checks === 0
                                                ? 'No data'
                                                : `${d.uptime === null ? 'All checks failed' : percent(d.uptime) + ' up'}${d.avg_ms !== null ? ` · ${d.avg_ms} ms avg` : ''} · ${d.checks} checks`}
                                        </TooltipContent>
                                    </Tooltip>
                                ))}
                            </div>
                            <div className="mt-1.5 flex justify-between text-[10px] text-muted-foreground">
                                <span>30 days ago</span>
                                <span>Today</span>
                            </div>
                        </div>

                        <div className="border-t pt-5">
                            <div className="mb-2 flex flex-wrap items-center justify-between gap-2 text-xs">
                                <span className="font-medium">Response time, last 3 hours</span>
                                {uptime.last_check && (
                                    <span className="text-muted-foreground">
                                        Last check <TimeAgo value={uptime.last_check.at} /> ·{' '}
                                        <span className={uptime.last_check.success ? 'text-emerald-700 dark:text-emerald-400' : 'text-red-600 dark:text-red-400'}>
                                            {uptime.last_check.status ? `HTTP ${uptime.last_check.status}` : 'no answer'} in {uptime.last_check.ms} ms
                                        </span>
                                    </span>
                                )}
                            </div>
                            <Suspense fallback={<Skeleton className="h-[120px] w-full" />}>
                                <UptimeChart buckets={uptime.buckets} />
                            </Suspense>
                            <div className="mt-3 flex flex-wrap items-center gap-x-4 gap-y-1 text-[11px] text-muted-foreground">
                                <Legend className="bg-chart-1">Average response</Legend>
                                <Legend className="bg-status-read">Some checks failed</Legend>
                                <Legend className="bg-status-open">All checks failed</Legend>
                                <Legend className="bg-muted">No data</Legend>
                            </div>
                        </div>
                    </div>
                )}
            </CardContent>
        </Card>
    );
}

function Legend({ className, children }: { className: string; children: React.ReactNode }) {
    return (
        <span className="inline-flex items-center gap-1.5">
            <span className={cn('size-2 rounded-[2px]', className)} />
            {children}
        </span>
    );
}
