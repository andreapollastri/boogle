import { Link } from '@inertiajs/react';
import { FolderPlusIcon, PlusIcon, SearchIcon } from 'lucide-react';
import { useMemo, useState } from 'react';
import { route } from 'ziggy-js';

import { EmptyState, Kbd, PageHeader } from '@/components/page-header';
import { Sparkline } from '@/components/sparkline';
import { HealthBadge } from '@/components/status';
import { TimeAgo } from '@/components/time';
import { Button } from '@/components/ui/button';
import { Card } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import AppLayout from '@/layouts/app-layout';
import { number } from '@/lib/format';
import { cn } from '@/lib/utils';
import type { ProjectCard } from '@/types';

type Project = ProjectCard & { activity: number[]; can_manage: boolean };

interface Props {
    projects: Project[];
    groups: { id: string; title: string; projects_count: number }[];
    selectedGroupId: string | null;
}

export default function ProjectsIndex({ projects, groups, selectedGroupId }: Props) {
    const [query, setQuery] = useState('');
    const q = query.trim().toLowerCase();

    const visible = useMemo(
        () => projects.filter((p) => !q || [p.title, p.url, p.group?.title, p.description].some((v) => v?.toLowerCase().includes(q))),
        [projects, q],
    );

    const newProject = (
        <Button asChild>
            <Link href={route('panel.projects.create')}>
                <PlusIcon />
                New project
            </Link>
        </Button>
    );

    return (
        <AppLayout title="Projects" breadcrumbs={[{ title: 'Projects' }]}>
            <PageHeader title="Projects" description="Every application Boogle watches for exceptions and downtime." actions={newProject} />

            {projects.length === 0 && !selectedGroupId ? (
                <Card>
                    <EmptyState
                        icon={<FolderPlusIcon />}
                        title="No projects yet"
                        description="Create a project, install the client in your Laravel app, and exceptions start arriving."
                        action={newProject}
                    />
                </Card>
            ) : (
                <>
                    <div className="mb-5 flex flex-col gap-3 sm:flex-row sm:items-center">
                        <div className="relative sm:w-72">
                            <SearchIcon className="pointer-events-none absolute top-1/2 left-2.5 size-4 -translate-y-1/2 text-muted-foreground" />
                            <Input
                                type="search"
                                value={query}
                                onChange={(e) => setQuery(e.target.value)}
                                data-shortcut="search"
                                placeholder="Filter projects…"
                                className="pr-9 pl-8"
                            />
                            <Kbd className="absolute top-1/2 right-2 -translate-y-1/2">/</Kbd>
                        </div>
                        {groups.length > 0 && (
                            <div className="flex flex-wrap items-center gap-1.5">
                                <GroupChip href={route('panel.projects.index')} active={!selectedGroupId}>
                                    All
                                </GroupChip>
                                {groups.map((g) => (
                                    <GroupChip key={g.id} href={route('panel.projects.index', { group_id: g.id })} active={selectedGroupId === g.id}>
                                        {g.title} <span className="opacity-60 tabular-nums">{g.projects_count}</span>
                                    </GroupChip>
                                ))}
                            </div>
                        )}
                    </div>

                    {visible.length === 0 ? (
                        <Card>
                            <EmptyState title={q ? `No projects match “${query}”` : 'No projects in this group yet'} />
                        </Card>
                    ) : (
                        <div className="grid grid-cols-1 gap-4 md:grid-cols-2 2xl:grid-cols-3">
                            {visible.map((p) => (
                                <ProjectTile key={p.id} project={p} />
                            ))}
                        </div>
                    )}
                </>
            )}
        </AppLayout>
    );
}

function GroupChip({ href, active, children }: { href: string; active: boolean; children: React.ReactNode }) {
    return (
        <Link
            href={href}
            preserveScroll
            className={cn(
                'inline-flex h-7 items-center gap-1.5 rounded-full border px-3 text-xs font-medium transition-colors',
                active ? 'border-foreground bg-foreground text-background' : 'bg-background text-muted-foreground hover:text-foreground',
            )}
        >
            {children}
        </Link>
    );
}

function ProjectTile({ project: p }: { project: Project }) {
    return (
        <Card className={cn('group relative gap-0 py-0 transition-colors hover:border-foreground/20', p.health === 'offline' && 'border-status-open/40')}>
            <div className="flex-1 p-5">
                <div className="flex items-start gap-3">
                    <div className="flex size-10 shrink-0 items-center justify-center rounded-lg border bg-muted text-sm font-semibold">{p.title.charAt(0).toUpperCase()}</div>
                    <div className="min-w-0 flex-1">
                        <h3 className="truncate text-sm font-semibold">
                            <Link href={route('panel.projects.show', p.id)} className="outline-none after:absolute after:inset-0 after:rounded-xl focus-visible:underline">
                                {p.title}
                            </Link>
                        </h3>
                        <p className="truncate text-xs text-muted-foreground">
                            {p.host ?? 'No URL'}
                            {p.group && ` · ${p.group.title}`}
                        </p>
                    </div>
                    <HealthBadge health={p.health} className="relative z-10" />
                </div>

                <dl className="mt-5 grid grid-cols-3 gap-3 text-xs">
                    <div>
                        <dt className="text-muted-foreground">Open</dt>
                        <dd className={cn('mt-0.5 text-lg font-semibold tabular-nums', p.open_count ? 'text-red-600 dark:text-red-400' : '')}>{p.open_count}</dd>
                    </div>
                    <div>
                        <dt className="text-muted-foreground">Total</dt>
                        <dd className="mt-0.5 text-lg font-semibold tabular-nums">{number(p.total_exceptions)}</dd>
                    </div>
                    <div>
                        <dt className="text-muted-foreground">Last error</dt>
                        <dd className="relative z-10 mt-0.5 truncate text-sm leading-7 font-medium">
                            <TimeAgo value={p.last_error_at} short />
                        </dd>
                    </div>
                </dl>

                <div className="mt-4">
                    <Sparkline values={p.activity} height={26} />
                    <p className="mt-1 text-[10px] text-muted-foreground">Exceptions, last 14 days</p>
                </div>
            </div>
            <div className="relative z-10 flex items-center gap-4 rounded-b-xl border-t bg-muted/30 px-5 py-2.5 text-xs">
                <Link
                    href={route('panel.projects.exceptions.index', { project: p.id, ...(p.open_count ? { status: 'OPEN' } : {}) })}
                    className="font-medium hover:underline"
                >
                    {p.open_count ? `Triage ${p.open_count} open` : 'Exceptions'} →
                </Link>
                {p.can_manage && (
                    <>
                        <Link href={route('panel.projects.installation', p.id)} className="ml-auto text-muted-foreground hover:text-foreground">
                            Install
                        </Link>
                        <Link href={route('panel.projects.edit', p.id)} className="text-muted-foreground hover:text-foreground">
                            Settings
                        </Link>
                    </>
                )}
            </div>
        </Card>
    );
}
