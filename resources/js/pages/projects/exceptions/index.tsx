import { Link, router } from '@inertiajs/react';
import { CheckCheckIcon, CircleCheckBigIcon, SearchIcon, Trash2Icon, XIcon } from 'lucide-react';
import { useEffect, useState, type FormEvent } from 'react';
import { route } from 'ziggy-js';

import { ConfirmAction } from '@/components/confirm-action';
import { ExceptionName, IssueCode } from '@/components/exception-name';
import { EmptyState, Kbd } from '@/components/page-header';
import { Pagination } from '@/components/pagination';
import { ProjectHeader, projectCrumbs } from '@/components/project-header';
import { StatusBadge } from '@/components/status';
import { TimeAgo } from '@/components/time';
import { Button } from '@/components/ui/button';
import { Card } from '@/components/ui/card';
import { Checkbox } from '@/components/ui/checkbox';
import { Input } from '@/components/ui/input';
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '@/components/ui/select';
import { Switch } from '@/components/ui/switch';
import { Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from '@/components/ui/table';
import { Tooltip, TooltipContent, TooltipTrigger } from '@/components/ui/tooltip';
import AppLayout from '@/layouts/app-layout';
import { number } from '@/lib/format';
import { cn } from '@/lib/utils';
import type { ExceptionRow, Filters, Paginated, ProjectHeader as Header, Status } from '@/types';

interface Props {
    project: Header;
    exceptions: Paginated<ExceptionRow>;
    counts: Record<'ALL' | Status, number>;
    filters: Filters;
    sameAs: string | null;
}

const TABS: ['ALL' | Status, string][] = [
    ['ALL', 'All'],
    ['OPEN', 'Open'],
    ['READ', 'Read'],
    ['FIXED', 'Fixed'],
    ['DONE', 'Done'],
];

const KINDS: Record<Filters['kind'], string> = { all: 'All types', bug: 'Bugs · #BUG', group: 'Group prefix', outage: 'Outages · #OUT' };

function query(filters: Filters, overrides: Partial<Record<keyof Filters | 'page', string | boolean | null>> = {}) {
    const merged = { ...filters, ...overrides } as Record<string, unknown>;
    const out: Record<string, string> = {};

    if (merged.status && merged.status !== 'ALL') out.status = String(merged.status);
    if (merged.search) out.search = String(merged.search);
    if (merged.date_from) out.date_from = String(merged.date_from);
    if (merged.date_to) out.date_to = String(merged.date_to);
    if (merged.kind && merged.kind !== 'all') out.kind = String(merged.kind);
    if (merged.grouped) out.grouped = '1';
    if (merged.fingerprint) out.fingerprint = String(merged.fingerprint);

    return out;
}

export default function ExceptionsIndex({ project, exceptions, counts, filters, sameAs }: Props) {
    const [search, setSearch] = useState(filters.search ?? '');
    const [selected, setSelected] = useState<string[]>([]);
    const ids = exceptions.data.map((e) => e.id);
    const url = route('panel.projects.exceptions.index', project.id);

    useEffect(() => setSelected([]), [exceptions.current_page, filters]);
    useEffect(() => setSearch(filters.search ?? ''), [filters.search]);

    const apply = (overrides: Parameters<typeof query>[1]) =>
        router.get(url, query(filters, overrides), { preserveState: true, preserveScroll: true, replace: true });

    const submitSearch = (event: FormEvent) => {
        event.preventDefault();
        apply({ search: search.trim() || null });
    };

    const bulk = (action: Status | 'delete') =>
        router.post(route('panel.projects.exceptions.bulk', project.id), { ids: selected, action }, { preserveScroll: true, onSuccess: () => setSelected([]) });

    const narrowed = !!(filters.search || filters.date_from || filters.date_to || filters.kind !== 'all' || filters.grouped || filters.fingerprint);
    const allSelected = ids.length > 0 && selected.length === ids.length;

    return (
        <AppLayout title={`Exceptions — ${project.title}`} breadcrumbs={projectCrumbs(project, 'Exceptions')} wide>
            <ProjectHeader project={project} active="exceptions" />

            <Card className="gap-0 overflow-hidden py-0">
                <div className="flex items-center gap-1 overflow-x-auto border-b px-3">
                    {TABS.map(([key, label]) => {
                        const active = filters.status === key;

                        return (
                            <Link
                                key={key}
                                href={url}
                                data={query(filters, { status: key, page: null })}
                                preserveState
                                preserveScroll
                                className={cn(
                                    '-mb-px flex items-center gap-1.5 border-b-2 px-3 py-3 text-sm font-medium whitespace-nowrap transition-colors',
                                    active ? 'border-foreground text-foreground' : 'border-transparent text-muted-foreground hover:text-foreground',
                                )}
                            >
                                {label}
                                <span className={cn('rounded-full px-1.5 py-0.5 text-[11px] tabular-nums', active ? 'bg-foreground text-background' : 'bg-muted text-muted-foreground')}>
                                    {number(counts[key])}
                                </span>
                            </Link>
                        );
                    })}
                </div>

                <div className="space-y-3 border-b px-4 py-3">
                    <div className="flex flex-col gap-2 lg:flex-row lg:items-center">
                        <form onSubmit={submitSearch} className="relative flex-1">
                            <SearchIcon className="pointer-events-none absolute top-1/2 left-2.5 size-4 -translate-y-1/2 text-muted-foreground" />
                            <Input
                                type="search"
                                value={search}
                                onChange={(e) => setSearch(e.target.value)}
                                onBlur={() => search.trim() !== (filters.search ?? '') && apply({ search: search.trim() || null })}
                                data-shortcut="search"
                                placeholder="Search an issue code (#BUG12), class, message, file, URL or host…"
                                className="pr-9 pl-8"
                            />
                            <Kbd className="absolute top-1/2 right-2 -translate-y-1/2">/</Kbd>
                        </form>
                        <div className="flex flex-wrap items-center gap-2">
                            <Select value={filters.kind} onValueChange={(v) => apply({ kind: v, page: null })}>
                                <SelectTrigger size="sm" className="w-40" aria-label="Type">
                                    <SelectValue />
                                </SelectTrigger>
                                <SelectContent>
                                    {Object.entries(KINDS).map(([value, label]) => (
                                        <SelectItem key={value} value={value}>
                                            {label}
                                        </SelectItem>
                                    ))}
                                </SelectContent>
                            </Select>
                            <Input
                                type="date"
                                aria-label="From"
                                className="h-8 w-[9.5rem]"
                                value={filters.date_from ?? ''}
                                onChange={(e) => apply({ date_from: e.target.value || null, page: null })}
                            />
                            <span className="text-xs text-muted-foreground">→</span>
                            <Input
                                type="date"
                                aria-label="To"
                                className="h-8 w-[9.5rem]"
                                value={filters.date_to ?? ''}
                                onChange={(e) => apply({ date_to: e.target.value || null, page: null })}
                            />
                            <Tooltip>
                                <TooltipTrigger asChild>
                                    <label className="flex h-8 cursor-pointer items-center gap-2 rounded-md border px-2.5 text-xs font-medium shadow-xs">
                                        <Switch checked={filters.grouped} onCheckedChange={(v) => apply({ grouped: v, page: null })} />
                                        Latest per error
                                    </label>
                                </TooltipTrigger>
                                <TooltipContent>Show only the newest occurrence of each distinct error</TooltipContent>
                            </Tooltip>
                        </div>
                    </div>

                    {narrowed && (
                        <div className="flex flex-wrap items-center gap-2 text-xs">
                            <span className="text-muted-foreground">Filtered by</span>
                            {filters.search && <Chip onClear={() => apply({ search: null, page: null })}>“{filters.search}”</Chip>}
                            {filters.kind !== 'all' && <Chip onClear={() => apply({ kind: 'all', page: null })}>{KINDS[filters.kind]}</Chip>}
                            {(filters.date_from || filters.date_to) && (
                                <Chip onClear={() => apply({ date_from: null, date_to: null, page: null })}>
                                    {filters.date_from ?? '…'} → {filters.date_to ?? 'today'}
                                </Chip>
                            )}
                            {filters.grouped && <Chip onClear={() => apply({ grouped: false, page: null })}>Latest per error</Chip>}
                            {filters.fingerprint && <Chip onClear={() => apply({ fingerprint: null, page: null })}>Same error as {sameAs ?? 'the selected one'}</Chip>}
                            <Link href={url} data={filters.status !== 'ALL' ? { status: filters.status } : {}} className="ml-1 font-medium text-muted-foreground hover:text-foreground">
                                Clear all
                            </Link>
                        </div>
                    )}
                </div>

                {selected.length > 0 && (
                    <div className="sticky top-14 z-20 flex flex-wrap items-center gap-2 border-b bg-brand-soft/70 px-4 py-2 backdrop-blur">
                        <span className="text-sm font-medium tabular-nums">{selected.length} selected</span>
                        <Button variant="ghost" size="xs" onClick={() => setSelected([])}>
                            Clear
                        </Button>
                        <div className="ml-auto flex flex-wrap items-center gap-1.5">
                            <span className="mr-1 text-xs text-muted-foreground">Mark as</span>
                            {(['READ', 'FIXED', 'DONE'] as Status[]).map((s) => (
                                <Button key={s} variant="outline" size="xs" onClick={() => bulk(s)}>
                                    {s === 'DONE' ? <CheckCheckIcon /> : null}
                                    {s.charAt(0) + s.slice(1).toLowerCase()}
                                </Button>
                            ))}
                            <Button variant="outline" size="xs" onClick={() => bulk('OPEN')}>
                                Reopen
                            </Button>
                            <ConfirmAction
                                href={route('panel.projects.exceptions.bulk', project.id)}
                                method="post"
                                data={{ ids: selected, action: 'delete' }}
                                destructive
                                title={`Delete ${selected.length} ${selected.length === 1 ? 'exception' : 'exceptions'}?`}
                                description="They are gone for good, with their history."
                                confirm="Delete"
                                onSuccess={() => setSelected([])}
                                trigger={
                                    <Button variant="outline" size="xs" className="text-destructive">
                                        <Trash2Icon />
                                        Delete
                                    </Button>
                                }
                            />
                        </div>
                    </div>
                )}

                {exceptions.data.length === 0 ? (
                    <EmptyState
                        icon={<CircleCheckBigIcon />}
                        title={narrowed || filters.status !== 'ALL' ? 'No exceptions match these filters' : 'No exceptions yet'}
                        description={
                            narrowed || filters.status !== 'ALL' ? (
                                <Link href={url} className="font-medium text-foreground hover:underline">
                                    Show everything
                                </Link>
                            ) : project.can_manage ? (
                                <>
                                    Wire up the client from the{' '}
                                    <Link href={route('panel.projects.installation', project.id)} className="font-medium text-foreground hover:underline">
                                        installation guide
                                    </Link>
                                    .
                                </>
                            ) : undefined
                        }
                        className="py-16"
                    />
                ) : (
                    <Table>
                        <TableHeader className="bg-muted/40">
                            <TableRow className="hover:bg-transparent">
                                <TableHead className="w-10 pl-4">
                                    <Checkbox
                                        checked={allSelected ? true : selected.length ? 'indeterminate' : false}
                                        onCheckedChange={() => setSelected(allSelected ? [] : ids)}
                                        aria-label="Select every exception on this page"
                                    />
                                </TableHead>
                                <TableHead className="w-px">Issue</TableHead>
                                <TableHead>Exception</TableHead>
                                <TableHead className="hidden w-px text-right md:table-cell">Seen</TableHead>
                                <TableHead className="w-px">Status</TableHead>
                                <TableHead className="w-px pr-4 text-right">When</TableHead>
                            </TableRow>
                        </TableHeader>
                        <TableBody>
                            {exceptions.data.map((e) => {
                                const href = route('panel.projects.exceptions.show', [project.id, e.id]);
                                const checked = selected.includes(e.id);

                                return (
                                    <TableRow
                                        key={e.id}
                                        data-state={checked ? 'selected' : undefined}
                                        className="cursor-pointer"
                                        onClick={(event) => {
                                            if ((event.target as HTMLElement).closest('a, button, input, label, [role="checkbox"]')) return;
                                            if (event.metaKey || event.ctrlKey) window.open(href, '_blank');
                                            else router.visit(href);
                                        }}
                                    >
                                        <TableCell className="pl-4 align-top">
                                            <Checkbox
                                                checked={checked}
                                                onCheckedChange={(v) => setSelected((s) => (v ? [...s, e.id] : s.filter((id) => id !== e.id)))}
                                                aria-label={`Select ${e.issue_code ?? 'exception'}`}
                                                className="mt-0.5"
                                            />
                                        </TableCell>
                                        <TableCell className="align-top whitespace-nowrap">
                                            <Link href={href} className="hover:underline">
                                                <IssueCode code={e.issue_code} />
                                            </Link>
                                        </TableCell>
                                        <TableCell className="max-w-0 align-top">
                                            <div className="flex min-w-0 items-center gap-2">
                                                {e.status === 'OPEN' && <span className="size-1.5 shrink-0 rounded-full bg-status-open" title="Not looked at yet" />}
                                                <ExceptionName name={e.exception} namespace className="truncate text-sm" />
                                            </div>
                                            <p className="mt-0.5 line-clamp-1 text-xs text-muted-foreground" title={e.error}>
                                                {e.error || '—'}
                                            </p>
                                            {e.where && <p className="mt-1 truncate font-mono text-[11px] text-muted-foreground/80">{e.where}</p>}
                                        </TableCell>
                                        <TableCell className="hidden text-right align-top md:table-cell">
                                            {(e.seen ?? 1) > 1 ? (
                                                <Link
                                                    href={url}
                                                    data={{ fingerprint: e.fingerprint ?? '' }}
                                                    className="inline-flex rounded-md bg-muted px-1.5 py-0.5 text-[11px] font-semibold tabular-nums hover:bg-brand-soft hover:text-brand-foreground"
                                                    title={`Reported ${e.seen} times — show them all`}
                                                >
                                                    ×{e.seen}
                                                </Link>
                                            ) : (
                                                <span className="text-[11px] text-muted-foreground/60">×1</span>
                                            )}
                                        </TableCell>
                                        <TableCell className="align-top">
                                            <StatusBadge status={e.status} />
                                        </TableCell>
                                        <TableCell className="pr-4 text-right align-top text-xs text-muted-foreground">
                                            <TimeAgo value={e.created_at} short />
                                        </TableCell>
                                    </TableRow>
                                );
                            })}
                        </TableBody>
                    </Table>
                )}

                <Pagination page={exceptions} noun="exceptions" />
            </Card>
        </AppLayout>
    );
}

function Chip({ children, onClear }: { children: React.ReactNode; onClear: () => void }) {
    return (
        <button
            type="button"
            onClick={onClear}
            className="inline-flex cursor-pointer items-center gap-1 rounded-full bg-brand-soft px-2.5 py-1 font-medium text-brand-foreground hover:bg-brand-soft/70"
        >
            <span className="max-w-60 truncate">{children}</span>
            <XIcon className="size-3" />
        </button>
    );
}
