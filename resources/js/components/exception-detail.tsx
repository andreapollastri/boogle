import { ChevronRightIcon, CodeIcon, SparklesIcon } from 'lucide-react';
import { useState } from 'react';

import { CopyButton } from '@/components/copy-button';
import { IssueCode } from '@/components/exception-name';
import { EmptyState } from '@/components/page-header';
import { StatusBadge } from '@/components/status';
import { TimeAgo } from '@/components/time';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardAction, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';
import { Collapsible, CollapsibleContent, CollapsibleTrigger } from '@/components/ui/collapsible';
import { exceptionMarkdown, exceptionPrompt } from '@/lib/export';
import { formatDateTime, formatDuration, number } from '@/lib/format';
import { cn, namespaceOf, shortClass } from '@/lib/utils';
import type { ExceptionDetail, Frame, HttpContext } from '@/types';

export function ExportButtons({ exception }: { exception: ExceptionDetail }) {
    return (
        <>
            <CopyButton value={() => exceptionMarkdown(exception.export)} label="Copy Markdown" size="sm" />
            <CopyButton value={() => exceptionPrompt(exception.export)} label="Copy AI prompt" size="sm" />
        </>
    );
}

export function ExceptionSummary({
    exception,
    similar,
}: {
    exception: ExceptionDetail;
    similar?: { total: number; first_seen: string; last_seen: string };
}) {
    const short = shortClass(exception.exception);
    const ns = namespaceOf(exception.exception);

    return (
        <Card className="gap-0 overflow-hidden py-0">
            <div className="flex flex-wrap items-center gap-x-3 gap-y-2 border-b px-6 py-3">
                {exception.issue_code && (
                    <span className="rounded-md border border-brand/20 bg-brand-soft px-2 py-0.5">
                        <IssueCode code={exception.issue_code} className="font-semibold" />
                    </span>
                )}
                <StatusBadge status={exception.status} />
                <span className="text-xs text-muted-foreground">
                    {formatDateTime(exception.created_at)} · <TimeAgo value={exception.created_at} />
                </span>
                {exception.host && <span className="font-mono text-xs text-muted-foreground">{exception.host}</span>}
            </div>
            <div className="p-6">
                <h2 className="text-lg font-semibold tracking-tight break-words">{short}</h2>
                {ns && <p className="mt-0.5 font-mono text-xs break-all text-muted-foreground">{exception.exception}</p>}
                {exception.error && (
                    <pre className="mt-4 overflow-x-auto rounded-lg border border-status-open/25 bg-status-open/5 px-4 py-3 font-mono text-[13px] leading-relaxed break-words whitespace-pre-wrap text-red-700 dark:text-red-300">
                        {exception.error}
                    </pre>
                )}
                {exception.file && (
                    <p className="mt-3 flex items-center gap-1.5 font-mono text-xs break-all text-muted-foreground">
                        <CodeIcon className="size-3.5 shrink-0" />
                        <span>
                            {exception.file}
                            {exception.line !== null && <span className="text-brand-foreground">:{exception.line}</span>}
                        </span>
                    </p>
                )}
                {similar && (
                    <dl className="mt-5 grid grid-cols-3 gap-3 border-t pt-4 text-xs">
                        <div>
                            <dt className="text-muted-foreground">Seen</dt>
                            <dd className="mt-0.5 text-sm font-semibold tabular-nums">
                                {number(similar.total)} {similar.total === 1 ? 'time' : 'times'}
                            </dd>
                        </div>
                        <div>
                            <dt className="text-muted-foreground">First seen</dt>
                            <dd className="mt-0.5 font-medium">
                                <TimeAgo value={similar.first_seen} />
                            </dd>
                        </div>
                        <div>
                            <dt className="text-muted-foreground">Last seen</dt>
                            <dd className="mt-0.5 font-medium">
                                <TimeAgo value={similar.last_seen} />
                            </dd>
                        </div>
                    </dl>
                )}
            </div>
        </Card>
    );
}

export function OutageCard({ exception }: { exception: ExceptionDetail }) {
    const outage = exception.outage;
    const recovered = outage?.recovered_at ?? null;

    return (
        <Card className="gap-4">
            <CardHeader>
                <CardTitle className="text-sm">Outage</CardTitle>
            </CardHeader>
            <CardContent>
                <dl className="grid grid-cols-1 gap-4 text-xs sm:grid-cols-3">
                    <div>
                        <dt className="text-muted-foreground">Went offline</dt>
                        <dd className="mt-0.5 font-medium">{formatDateTime(exception.created_at)}</dd>
                    </div>
                    <div>
                        <dt className="text-muted-foreground">Back online</dt>
                        <dd className={cn('mt-0.5 font-medium', !recovered && 'text-red-600 dark:text-red-400')}>{recovered ? formatDateTime(recovered) : 'Still offline'}</dd>
                    </div>
                    <div>
                        <dt className="text-muted-foreground">Duration</dt>
                        <dd className="mt-0.5 font-medium">{outage?.duration ?? `${formatDuration(exception.created_at, recovered)}${recovered ? '' : ' so far'}`}</dd>
                    </div>
                </dl>
                {exception.full_url && <p className="mt-4 font-mono text-xs break-all text-muted-foreground">GET {exception.full_url}</p>}
            </CardContent>
        </Card>
    );
}

function FrameRow({ frame }: { frame: Frame }) {
    return (
        <li className={cn('flex gap-3 px-6 py-2.5', frame.vendor ? 'text-muted-foreground' : 'bg-brand-soft/30 shadow-[inset_2px_0_0_var(--brand)]')}>
            <span className={cn('w-5 shrink-0 pt-px text-right text-[10px] tabular-nums', frame.vendor ? 'text-muted-foreground/60' : 'text-brand-foreground')}>{frame.index}</span>
            <div className="min-w-0">
                {frame.call && <p className={cn('break-all', !frame.vendor && 'font-medium text-foreground')}>{frame.call}</p>}
                <p className={cn('break-all', frame.call && 'mt-0.5 text-[11px]', 'text-muted-foreground')}>
                    {frame.file ?? '[internal function]'}
                    {frame.line !== null && <span className={frame.vendor ? '' : 'text-brand-foreground'}>:{frame.line}</span>}
                </p>
            </div>
        </li>
    );
}

/** The stack trace: application frames stand out, consecutive vendor frames fold. */
export function StackTrace({ exception }: { exception: ExceptionDetail }) {
    const [expanded, setExpanded] = useState(false);
    const frames = exception.frames;
    const appFrames = frames.filter((f) => !f.vendor).length;

    const groups: { vendor: boolean; frames: Frame[] }[] = [];
    for (const frame of frames) {
        const last = groups[groups.length - 1];
        if (frame.vendor && last?.vendor) last.frames.push(frame);
        else groups.push({ vendor: frame.vendor, frames: [frame] });
    }

    return (
        <Card className="gap-0 overflow-hidden py-0">
            <CardHeader className="border-b py-4">
                <CardTitle className="text-sm">Stack trace</CardTitle>
                <CardDescription className="text-xs">
                    {frames.length} {frames.length === 1 ? 'frame' : 'frames'} · {appFrames} in application code
                    {exception.root && <span className="font-mono"> · {exception.root}</span>}
                </CardDescription>
                {frames.length > appFrames && (
                    <CardAction>
                        <Button variant="ghost" size="xs" onClick={() => setExpanded((v) => !v)}>
                            {expanded ? 'Fold vendor frames' : 'Unfold vendor frames'}
                        </Button>
                    </CardAction>
                )}
            </CardHeader>
            <ol className="divide-y font-mono text-xs">
                {exception.file && (
                    <li className="flex gap-3 bg-status-open/5 px-6 py-3">
                        <span className="w-5 shrink-0 pt-px text-right text-[10px] text-red-500">↯</span>
                        <div className="min-w-0">
                            <p className="break-all text-red-800 dark:text-red-200">
                                <span className="font-semibold">{exception.file}</span>
                                {exception.line !== null && <span className="text-red-500">:{exception.line}</span>}
                            </p>
                            <p className="mt-0.5 font-sans text-[11px] text-red-600 dark:text-red-400">Thrown here</p>
                        </div>
                    </li>
                )}
                {frames.length === 0 && <li className="px-6 py-6 text-center font-sans text-xs text-muted-foreground">No stack frames were reported (fatal errors have none).</li>}
                {groups.map((group, i) =>
                    group.vendor && group.frames.length > 1 && !expanded ? (
                        <VendorGroup key={i} frames={group.frames} />
                    ) : (
                        group.frames.map((frame) => <FrameRow key={frame.index} frame={frame} />)
                    ),
                )}
            </ol>
        </Card>
    );
}

function VendorGroup({ frames }: { frames: Frame[] }) {
    const [open, setOpen] = useState(false);

    if (open) return frames.map((frame) => <FrameRow key={frame.index} frame={frame} />);

    return (
        <li>
            <button
                type="button"
                onClick={() => setOpen(true)}
                className="flex w-full cursor-pointer items-center gap-3 px-6 py-2 text-left font-sans text-[11px] text-muted-foreground hover:bg-muted/50 hover:text-foreground"
            >
                <span className="w-5 shrink-0 text-right">⋯</span>
                {frames.length} vendor frames
            </button>
        </li>
    );
}

const METHOD_CLASS: Record<string, string> = {
    GET: 'bg-emerald-500/10 text-emerald-700 ring-emerald-600/20 dark:text-emerald-300',
    POST: 'bg-sky-500/10 text-sky-700 ring-sky-600/20 dark:text-sky-300',
    PUT: 'bg-amber-500/10 text-amber-800 ring-amber-600/20 dark:text-amber-200',
    PATCH: 'bg-amber-500/10 text-amber-800 ring-amber-600/20 dark:text-amber-200',
    DELETE: 'bg-red-500/10 text-red-700 ring-red-600/20 dark:text-red-300',
};

export function RequestCard({ http }: { http: HttpContext }) {
    return (
        <Card className="gap-4">
            <CardHeader>
                <CardTitle className="text-sm">Request</CardTitle>
                {http.flags.length > 0 && (
                    <CardAction className="flex flex-wrap gap-1">
                        {http.flags.map((flag) => (
                            <Badge key={flag} variant="secondary" className="px-1.5 text-[10px] tracking-wide uppercase">
                                {flag}
                            </Badge>
                        ))}
                    </CardAction>
                )}
            </CardHeader>
            <CardContent className="space-y-4">
                {http.url && (
                    <div className="flex items-start gap-2">
                        {http.method && (
                            <span
                                className={cn(
                                    'mt-px shrink-0 rounded px-1.5 py-0.5 font-mono text-[11px] font-semibold ring-1 ring-inset',
                                    METHOD_CLASS[http.method] ?? 'bg-muted text-muted-foreground ring-border',
                                )}
                            >
                                {http.method}
                            </span>
                        )}
                        <a href={http.url} target="_blank" rel="noopener noreferrer" className="min-w-0 flex-1 font-mono text-xs leading-5 break-all hover:underline">
                            {http.url}
                        </a>
                        <CopyButton value={http.url} variant="ghost" />
                    </div>
                )}

                {http.facts.length > 0 && (
                    <dl className="grid grid-cols-1 gap-x-6 gap-y-3 text-xs sm:grid-cols-2">
                        {http.facts.map((fact) => (
                            <div key={fact.label} className={cn(['User agent', 'Referer'].includes(fact.label) && 'sm:col-span-2')}>
                                <dt className="text-muted-foreground">{fact.label}</dt>
                                <dd className={cn('mt-0.5 break-all', fact.mono ? 'font-mono text-[11px]' : 'font-medium')}>{fact.value}</dd>
                            </div>
                        ))}
                    </dl>
                )}

                {http.sections.map((section) => (
                    <Collapsible key={section.key} defaultOpen={section.open} className="group/section rounded-lg border">
                        <CollapsibleTrigger className="flex w-full cursor-pointer items-center justify-between gap-2 px-3.5 py-2.5 text-xs font-medium hover:bg-muted/50">
                            <span className="inline-flex items-center gap-2">
                                <ChevronRightIcon className="size-3.5 text-muted-foreground transition-transform group-data-[state=open]/section:rotate-90" />
                                {section.label}
                            </span>
                            {section.count !== null && (
                                <span className="text-[11px] text-muted-foreground">
                                    {section.count} {section.count === 1 ? 'key' : 'keys'}
                                </span>
                            )}
                        </CollapsibleTrigger>
                        <CollapsibleContent className="border-t">
                            {section.rows ? (
                                <table className="w-full text-xs">
                                    <tbody className="divide-y">
                                        {section.rows.map(([key, value]) => (
                                            <tr key={key}>
                                                <td className="w-1/3 px-3.5 py-2 align-top font-mono text-[11px] text-muted-foreground">{key}</td>
                                                <td className="px-3.5 py-2 font-mono text-[11px] break-all">{value}</td>
                                            </tr>
                                        ))}
                                    </tbody>
                                </table>
                            ) : (
                                <pre className="overflow-x-auto p-3.5 font-mono text-[11px] leading-relaxed">{section.json}</pre>
                            )}
                        </CollapsibleContent>
                    </Collapsible>
                ))}

                {http.other && (
                    <Collapsible className="group/section rounded-lg border">
                        <CollapsibleTrigger className="flex w-full cursor-pointer items-center gap-2 px-3.5 py-2.5 text-xs font-medium hover:bg-muted/50">
                            <ChevronRightIcon className="size-3.5 text-muted-foreground transition-transform group-data-[state=open]/section:rotate-90" />
                            Other context
                        </CollapsibleTrigger>
                        <CollapsibleContent className="border-t">
                            <pre className="overflow-x-auto p-3.5 font-mono text-[11px]">{http.other}</pre>
                        </CollapsibleContent>
                    </Collapsible>
                )}

                {http.hidden.length > 0 && (
                    <p className="text-[11px] text-muted-foreground">
                        {http.hidden.map((h) => h.charAt(0).toUpperCase() + h.slice(1)).join(' and ')} hidden by the privacy settings of this Boogle.
                    </p>
                )}
            </CardContent>
        </Card>
    );
}

const RUNTIME_LABELS: Record<string, string> = { php: 'PHP', laravel: 'Laravel', driver: 'Database', memory: 'Memory' };

export function KeyValueCard({ title, values, labels = RUNTIME_LABELS }: { title: string; values: Record<string, unknown>; labels?: Record<string, string> }) {
    return (
        <Card className="gap-3">
            <CardHeader>
                <CardTitle className="text-sm">{title}</CardTitle>
            </CardHeader>
            <CardContent>
                <dl className="space-y-1.5 text-xs">
                    {Object.entries(values).map(([key, value]) => (
                        <div key={key} className="flex justify-between gap-3">
                            <dt className="text-muted-foreground">{labels[key] ?? key}</dt>
                            <dd className="truncate font-mono">{String(value)}</dd>
                        </div>
                    ))}
                </dl>
            </CardContent>
        </Card>
    );
}

export function AdditionalCard({ data }: { data: Record<string, unknown> }) {
    const json = JSON.stringify(data, null, 2);

    return (
        <Card className="gap-3">
            <CardHeader>
                <CardTitle className="text-sm">Additional data</CardTitle>
                <CardAction>
                    <CopyButton value={json} variant="ghost" />
                </CardAction>
            </CardHeader>
            <CardContent>
                <pre className="overflow-x-auto rounded-lg bg-muted/50 p-4 font-mono text-[11px]">{json}</pre>
            </CardContent>
        </Card>
    );
}

export function NoContext() {
    return (
        <Card>
            <EmptyState icon={<SparklesIcon />} title="No request context" description="The client sent no HTTP details with this exception (a console command or a job)." />
        </Card>
    );
}

