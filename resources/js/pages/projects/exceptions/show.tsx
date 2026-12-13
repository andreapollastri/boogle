import { Link, router, useForm } from '@inertiajs/react';
import { ArrowLeftIcon, ChevronDownIcon, ChevronUpIcon, GlobeIcon, Link2Icon, Link2OffIcon, LoaderCircleIcon } from 'lucide-react';
import { useEffect, useState } from 'react';
import { route } from 'ziggy-js';

import { CopyButton } from '@/components/copy-button';
import { AdditionalCard, ExceptionSummary, ExportButtons, KeyValueCard, OutageCard, RequestCard, StackTrace } from '@/components/exception-detail';
import { IssueCode } from '@/components/exception-name';
import { Kbd } from '@/components/page-header';
import { ProjectHeader, projectCrumbs } from '@/components/project-header';
import { STATUS_META, StatusBadge } from '@/components/status';
import { TimeAgo } from '@/components/time';
import { Alert, AlertDescription } from '@/components/ui/alert';
import { Avatar, AvatarFallback } from '@/components/ui/avatar';
import { Button } from '@/components/ui/button';
import { Card, CardAction, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';
import { Checkbox } from '@/components/ui/checkbox';
import { Label } from '@/components/ui/label';
import { Textarea } from '@/components/ui/textarea';
import { Tooltip, TooltipContent, TooltipTrigger } from '@/components/ui/tooltip';
import AppLayout from '@/layouts/app-layout';
import { formatDateTime, number } from '@/lib/format';
import { cn, initials, shortClass } from '@/lib/utils';
import type { ExceptionDetail, HistoryEvent, ProjectHeader as Header, Status } from '@/types';

interface Neighbour {
    id: string;
    issue_code: string | null;
}

interface Props {
    project: Header;
    exception: ExceptionDetail;
    history: HistoryEvent[];
    occurrences: { id: string; issue_code: string | null; status: Status; created_at: string }[];
    similar: { total: number; first_seen: string; last_seen: string };
    list: {
        query: Record<string, string>;
        status: 'ALL' | Status;
        narrowed: boolean;
        newer: Neighbour | null;
        older: Neighbour | null;
        position: number | null;
        total: number;
    };
}

const SOURCE: Record<HistoryEvent['source'], [string, string]> = {
    panel: ['Panel', 'bg-muted text-muted-foreground'],
    api: ['API', 'bg-brand-soft text-brand-foreground'],
    bulk: ['Bulk', 'bg-status-read/15 text-amber-800 dark:text-amber-200'],
    system: ['Automatic', 'bg-muted text-muted-foreground'],
    view: ['Viewed', 'bg-status-fixed/12 text-sky-800 dark:text-sky-200'],
    mcp: ['MCP', 'bg-brand-soft text-brand-foreground'],
};

export default function ExceptionShow({ project, exception, history, occurrences, similar, list }: Props) {
    const listUrl = route('panel.projects.exceptions.index', { project: project.id, ...list.query });
    const listLabel = list.status === 'ALL' ? 'all exceptions' : STATUS_META[list.status].label;
    const title = `${exception.issue_code ? exception.issue_code + ' ' : ''}${shortClass(exception.exception)}`;

    return (
        <AppLayout title={title} breadcrumbs={projectCrumbs(project, exception.issue_code ?? 'Exception')} wide>
            <ProjectHeader project={project} active="exceptions" />

            <div className="mb-5 flex flex-wrap items-center gap-2">
                <Button variant="ghost" size="sm" asChild>
                    <Link href={listUrl} data-shortcut="back">
                        <ArrowLeftIcon />
                        Back to the list
                    </Link>
                </Button>

                <div className="flex items-center rounded-md border shadow-xs">
                    <NeighbourLink project={project.id} target={list.newer} direction="newer" />
                    <span className="border-x px-2.5 py-1 text-xs text-muted-foreground tabular-nums">
                        {list.position ? `${number(list.position)} / ${number(list.total)}` : `${number(list.total)} in the list`}
                    </span>
                    <NeighbourLink project={project.id} target={list.older} direction="older" />
                </div>
                <span className="hidden text-xs text-muted-foreground md:inline">
                    in {listLabel}
                    {list.narrowed ? ' (filtered)' : ''}
                </span>

                <div className="ml-auto flex flex-wrap items-center gap-2">
                    <ExportButtons exception={exception} />
                    <Tooltip>
                        <TooltipTrigger asChild>
                            <Button
                                variant="outline"
                                size="sm"
                                onClick={() => router.patch(route('panel.projects.exceptions.publish', [project.id, exception.id]), {}, { preserveScroll: true })}
                            >
                                {exception.published_url ? <Link2OffIcon /> : <Link2Icon />}
                                {exception.published_url ? 'Unshare' : 'Share link'}
                            </Button>
                        </TooltipTrigger>
                        <TooltipContent>{exception.published_url ? 'Turn the public link off' : 'A read-only link anyone can open, without the affected user'}</TooltipContent>
                    </Tooltip>
                </div>
            </div>

            {exception.published_url && (
                <Alert variant="info" className="mb-5 flex items-center">
                    <GlobeIcon />
                    <AlertDescription className="flex min-w-0 flex-1 flex-wrap items-center gap-x-3 gap-y-1">
                        <span>Anyone with the link can read this exception:</span>
                        <a href={exception.published_url} target="_blank" rel="noopener" className="min-w-0 truncate font-mono text-xs underline">
                            {exception.published_url}
                        </a>
                        <CopyButton value={exception.published_url} variant="ghost" className="ml-auto" />
                    </AlertDescription>
                </Alert>
            )}

            <div className="grid grid-cols-1 gap-6 xl:grid-cols-3">
                <div className="min-w-0 space-y-6 xl:col-span-2">
                    <ExceptionSummary exception={exception} similar={similar} />

                    {exception.is_outage ? (
                        <OutageCard exception={exception} />
                    ) : (
                        <>
                            <StackTrace exception={exception} />
                            {exception.http && <RequestCard http={exception.http} />}
                            {exception.additional && <AdditionalCard data={exception.additional} />}
                        </>
                    )}

                    <Card className="gap-5">
                        <CardHeader>
                            <CardTitle className="text-sm">History</CardTitle>
                            <CardDescription className="text-xs">Every status change: who, how and why.</CardDescription>
                        </CardHeader>
                        <CardContent>
                            <ol className="relative ml-1.5 space-y-5 border-l pl-6">
                                <li className="relative">
                                    <span className="absolute top-1 -left-[29.5px] size-2.5 rounded-full bg-muted-foreground/40 ring-4 ring-card" />
                                    <p className="text-xs text-muted-foreground">{formatDateTime(exception.created_at)}</p>
                                    <p className="mt-0.5 text-sm">{exception.is_outage ? 'The uptime check failed: outage opened' : 'Reported by the client'}</p>
                                </li>
                                {history.map((event) => (
                                    <li key={event.id} className="relative min-w-0">
                                        <span className={cn('absolute top-1 -left-[29.5px] size-2.5 rounded-full ring-4 ring-card', STATUS_META[event.to]?.dot)} />
                                        <div className="flex min-w-0 flex-wrap items-baseline gap-x-2 gap-y-0.5 text-xs">
                                            <time className="text-muted-foreground tabular-nums">{formatDateTime(event.created_at)}</time>
                                            <span className="font-medium">{event.user ?? 'Boogle'}</span>
                                            <span className={cn('rounded px-1.5 py-0.5 text-[10px] font-semibold tracking-wide uppercase', SOURCE[event.source]?.[1])}>
                                                {SOURCE[event.source]?.[0] ?? event.source}
                                            </span>
                                        </div>
                                        <div className="mt-1.5 flex items-center gap-2">
                                            <StatusBadge status={event.from} />
                                            <span className="text-muted-foreground">→</span>
                                            <StatusBadge status={event.to} />
                                        </div>
                                        {event.comment && (
                                            <p className="mt-2 rounded-lg border bg-muted/40 px-3 py-2 text-sm break-words whitespace-pre-wrap">{event.comment}</p>
                                        )}
                                    </li>
                                ))}
                            </ol>
                        </CardContent>
                    </Card>
                </div>

                <aside className="space-y-6 xl:sticky xl:top-20 xl:self-start">
                    <TriageCard key={exception.id} project={project.id} exception={exception} />

                    {exception.user && <AffectedUser user={exception.user} />}
                    {exception.storage && <KeyValueCard title="Runtime" values={exception.storage} />}

                    <Card className="gap-3">
                        <CardHeader>
                            <CardTitle className="text-sm">Other occurrences</CardTitle>
                            {similar.total > 1 && exception.fingerprint && (
                                <CardAction>
                                    <Link
                                        href={route('panel.projects.exceptions.index', { project: project.id, fingerprint: exception.fingerprint })}
                                        className="text-xs font-medium hover:underline"
                                    >
                                        All {number(similar.total)} →
                                    </Link>
                                </CardAction>
                            )}
                        </CardHeader>
                        <CardContent>
                            {occurrences.length === 0 ? (
                                <p className="text-xs text-muted-foreground">This is the only time this error was reported.</p>
                            ) : (
                                <ul className="-mx-2 space-y-0.5">
                                    {occurrences.map((o) => (
                                        <li key={o.id}>
                                            <Link
                                                href={route('panel.projects.exceptions.show', [project.id, o.id])}
                                                className="flex items-center justify-between gap-2 rounded-md px-2 py-1.5 text-xs hover:bg-muted/60"
                                            >
                                                <span className="flex min-w-0 items-center gap-2">
                                                    <IssueCode code={o.issue_code} className="w-16 shrink-0" />
                                                    <StatusBadge status={o.status} />
                                                </span>
                                                <TimeAgo value={o.created_at} short className="text-muted-foreground" />
                                            </Link>
                                        </li>
                                    ))}
                                </ul>
                            )}
                        </CardContent>
                    </Card>

                    <p className="flex flex-wrap items-center gap-1 px-1 text-[11px] text-muted-foreground">
                        <Kbd>J</Kbd> older · <Kbd>K</Kbd> newer · <Kbd>U</Kbd> back to the list
                    </p>
                </aside>
            </div>
        </AppLayout>
    );
}

function NeighbourLink({ project, target, direction }: { project: string; target: Neighbour | null; direction: 'newer' | 'older' }) {
    const Icon = direction === 'newer' ? ChevronUpIcon : ChevronDownIcon;
    const label = direction === 'newer' ? 'Newer' : 'Older';
    const content = (
        <>
            {direction === 'newer' && <Icon className="size-3.5" />}
            {label}
            {direction === 'older' && <Icon className="size-3.5" />}
        </>
    );

    if (!target) {
        return <span className="inline-flex cursor-not-allowed items-center gap-1 px-2.5 py-1 text-xs font-medium text-muted-foreground/50">{content}</span>;
    }

    return (
        <Tooltip>
            <TooltipTrigger asChild>
                <Link
                    href={route('panel.projects.exceptions.show', [project, target.id])}
                    data-shortcut={direction}
                    preserveScroll={false}
                    className="inline-flex items-center gap-1 px-2.5 py-1 text-xs font-medium hover:bg-accent"
                >
                    {content}
                </Link>
            </TooltipTrigger>
            <TooltipContent>
                {target.issue_code} · {direction === 'newer' ? 'K' : 'J'}
            </TooltipContent>
        </Tooltip>
    );
}

const NEXT_KEY = 'boogle.triage.next';

function TriageCard({ project, exception }: { project: string; exception: ExceptionDetail }) {
    const [note, setNote] = useState(false);
    const [next, setNext] = useState(() => {
        try {
            return localStorage.getItem(NEXT_KEY) !== '0';
        } catch {
            return true;
        }
    });
    const form = useForm({ status: exception.status as Status, comment: '', next });

    useEffect(() => {
        try {
            localStorage.setItem(NEXT_KEY, next ? '1' : '0');
        } catch {
            // Private mode: remembered for this page only.
        }
    }, [next]);

    const mark = (status: Status) => {
        form.transform((data) => ({ ...data, status, next }));
        form.patch(route('panel.projects.exceptions.mark', [project, exception.id]), {
            preserveScroll: true,
            onSuccess: () => {
                form.reset('comment');
                setNote(false);
            },
        });
    };

    return (
        <Card className="gap-4">
            <CardHeader>
                <CardTitle className="text-sm">Triage</CardTitle>
                <CardAction className="text-xs text-muted-foreground">
                    Now: <span className="font-semibold text-foreground">{STATUS_META[exception.status].label}</span>
                </CardAction>
            </CardHeader>
            <CardContent>
                <div className="grid grid-cols-2 gap-2">
                    {(Object.keys(STATUS_META) as Status[]).map((status) => {
                        const meta = STATUS_META[status];
                        const current = exception.status === status;

                        return (
                            <button
                                key={status}
                                type="button"
                                disabled={current || form.processing}
                                onClick={() => mark(status)}
                                className={cn(
                                    'flex cursor-pointer flex-col items-start rounded-lg border px-3 py-2 text-left transition-colors disabled:cursor-default',
                                    current ? 'border-foreground/30 bg-accent ring-1 ring-foreground/10' : 'hover:bg-accent/60',
                                )}
                            >
                                <span className="flex items-center gap-1.5 text-sm font-medium">
                                    {form.processing && form.data.status === status ? (
                                        <LoaderCircleIcon className="size-3 animate-spin" />
                                    ) : (
                                        <span className={cn('size-2 rounded-full', meta.dot)} />
                                    )}
                                    {meta.label}
                                </span>
                                <span className="mt-0.5 text-[11px] text-muted-foreground">{current ? 'Current status' : meta.hint}</span>
                            </button>
                        );
                    })}
                </div>

                {note ? (
                    <div className="mt-3 grid gap-1.5">
                        <Label htmlFor="comment" className="text-xs">
                            Note <span className="font-normal text-muted-foreground">(saved with the status change)</span>
                        </Label>
                        <Textarea
                            id="comment"
                            autoFocus
                            rows={3}
                            value={form.data.comment}
                            onChange={(e) => form.setData('comment', e.target.value)}
                            placeholder="Reproduced on staging, fix merged in 2.3…"
                        />
                    </div>
                ) : (
                    <Button variant="link" size="sm" className="mt-2 h-auto px-0 text-xs" onClick={() => setNote(true)}>
                        + Add a note
                    </Button>
                )}

                <div className="mt-4 flex items-center gap-2 border-t pt-3">
                    <Checkbox id="next" checked={next} onCheckedChange={(v) => setNext(v === true)} />
                    <Label htmlFor="next" className="text-xs font-normal text-muted-foreground">
                        Open the next exception after updating
                    </Label>
                </div>
            </CardContent>
        </Card>
    );
}

function AffectedUser({ user }: { user: Record<string, string | number | boolean> }) {
    const name = String(user.name ?? user.email ?? 'Unknown');
    const extra = Object.entries(user).filter(([key]) => !['name', 'email'].includes(key));

    return (
        <Card className="gap-3">
            <CardHeader>
                <CardTitle className="text-sm">Affected user</CardTitle>
            </CardHeader>
            <CardContent>
                <div className="flex items-center gap-3">
                    <Avatar className="size-9">
                        <AvatarFallback>{initials(name)}</AvatarFallback>
                    </Avatar>
                    <div className="min-w-0">
                        <p className="truncate text-sm font-medium">{user.name ? String(user.name) : 'Unknown'}</p>
                        {user.email && <p className="truncate text-xs text-muted-foreground">{String(user.email)}</p>}
                    </div>
                </div>
                {extra.length > 0 && (
                    <dl className="mt-3 space-y-1.5 border-t pt-3 text-xs">
                        {extra.map(([key, value]) => (
                            <div key={key} className="flex justify-between gap-3">
                                <dt className="text-muted-foreground">{key}</dt>
                                <dd className="truncate font-mono">{String(value)}</dd>
                            </div>
                        ))}
                    </dl>
                )}
            </CardContent>
        </Card>
    );
}
