import { Link } from '@inertiajs/react';
import { ArrowRightIcon, SparklesIcon } from 'lucide-react';
import { useState } from 'react';
import { route } from 'ziggy-js';

import { CopyField } from '@/components/copy-button';
import { ExceptionList } from '@/components/exception-list';
import { EmptyState } from '@/components/page-header';
import { ProjectHeader, projectCrumbs } from '@/components/project-header';
import { Sparkline } from '@/components/sparkline';
import { StatCard } from '@/components/stat-card';
import { TimeAgo } from '@/components/time';
import { Avatar, AvatarFallback } from '@/components/ui/avatar';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardAction, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';
import { UptimeCard, type Uptime } from '@/components/uptime-card';
import AppLayout from '@/layouts/app-layout';
import { formatDate, number, percent } from '@/lib/format';
import { initials } from '@/lib/utils';
import type { DailyActivity, ExceptionRow, ProjectHeader as Header, Status } from '@/types';

type Project = Header & {
    key: string;
    description: string | null;
    total_exceptions: number;
    last_error_at: string | null;
    created_at: string;
    prefix: string;
};

interface Props {
    project: Project;
    counts: Record<Status, number>;
    last24h: number;
    unresolved: ExceptionRow[];
    activity: DailyActivity[];
    team: { id: number; name: string; email: string; role: 'owner' | 'admin' | 'member' | 'group' }[];
    uptime: Uptime;
}

const ROLE: Record<Props['team'][number]['role'], string | null> = { owner: 'Owner', admin: 'Admin', group: 'Via group', member: null };

export default function ProjectOverview({ project, counts, last24h, unresolved, activity, team, uptime }: Props) {
    const [allTeam, setAllTeam] = useState(false);
    const exceptionsUrl = (status?: Status) => route('panel.projects.exceptions.index', { project: project.id, ...(status ? { status } : {}) });

    return (
        <AppLayout title={project.title} breadcrumbs={projectCrumbs(project)}>
            <ProjectHeader
                project={project}
                active="overview"
                actions={
                    <Button asChild>
                        <Link href={exceptionsUrl(counts.OPEN ? 'OPEN' : undefined)}>
                            {counts.OPEN ? 'Triage open exceptions' : 'View exceptions'}
                            <ArrowRightIcon />
                        </Link>
                    </Button>
                }
            />

            <div className="grid grid-cols-2 gap-3 lg:grid-cols-4 lg:gap-4">
                <StatCard label="Open" value={number(counts.OPEN)} tone={counts.OPEN ? 'danger' : 'success'} hint="Nobody has looked yet" href={exceptionsUrl('OPEN')} />
                <StatCard label="Read · Fixed" value={`${counts.READ} · ${counts.FIXED}`} hint="In progress, or waiting to be verified" href={exceptionsUrl('READ')} />
                <StatCard label="Last 24 hours" value={number(last24h)} hint={project.last_error_at ? <>Last error <TimeAgo value={project.last_error_at} /></> : 'No errors yet'} />
                <StatCard
                    label="Uptime · 30 days"
                    value={percent(uptime.uptime_30d)}
                    tone={uptime.status === 'disabled' ? 'muted' : uptime.status === 'offline' ? 'danger' : 'default'}
                    hint={uptime.status === 'disabled' ? 'Uptime checks are off' : uptime.avg_ms_30d !== null ? `${number(uptime.avg_ms_30d)} ms average answer` : 'Waiting for the first checks'}
                />
            </div>

            <div className="mt-6 grid grid-cols-1 gap-6 xl:grid-cols-3">
                <div className="min-w-0 space-y-6 xl:col-span-2">
                    <Card className="gap-0 overflow-hidden pb-0">
                        <CardHeader className="border-b pb-4">
                            <CardTitle className="text-sm">Unresolved exceptions</CardTitle>
                            <CardDescription className="text-xs">Open and read, newest first</CardDescription>
                            <CardAction>
                                <Link href={exceptionsUrl()} className="text-xs font-medium hover:underline">
                                    View all →
                                </Link>
                            </CardAction>
                        </CardHeader>
                        {unresolved.length === 0 ? (
                            <EmptyState icon={<SparklesIcon />} title="Nothing to triage" description="New exceptions from this project show up here." />
                        ) : (
                            <ExceptionList items={unresolved} />
                        )}
                    </Card>

                    <UptimeCard uptime={uptime} projectId={project.id} canManage={project.can_manage} />
                </div>

                <div className="space-y-6">
                    <Card className="gap-4">
                        <CardHeader>
                            <CardTitle className="text-sm">Project</CardTitle>
                        </CardHeader>
                        <CardContent>
                            <dl className="space-y-3 text-xs">
                                <div className="space-y-1.5">
                                    <dt className="text-muted-foreground">Project key</dt>
                                    <dd>
                                        <CopyField value={project.key} />
                                    </dd>
                                </div>
                                {project.description && (
                                    <div>
                                        <dt className="mb-1 text-muted-foreground">Description</dt>
                                        <dd className="text-sm">{project.description}</dd>
                                    </div>
                                )}
                                <Row label="Total exceptions">{number(project.total_exceptions)}</Row>
                                {project.group && (
                                    <Row label="Group">
                                        <Link href={route('panel.projects.index', { group_id: project.group.id })} className="hover:underline">
                                            {project.group.title}
                                        </Link>
                                    </Row>
                                )}
                                <Row label="Issue codes">
                                    <span className="inline-flex gap-1">
                                        <Badge variant="brand" className="font-mono">
                                            #{project.prefix}
                                        </Badge>
                                        <Badge variant="secondary" className="font-mono">
                                            #OUT
                                        </Badge>
                                    </span>
                                </Row>
                                <Row label="Created">{formatDate(project.created_at)}</Row>
                            </dl>
                            <div className="mt-4 border-t pt-4">
                                <p className="mb-2 text-xs text-muted-foreground">Last 14 days</p>
                                <Sparkline values={activity.map((d) => d.total)} height={36} />
                            </div>
                        </CardContent>
                    </Card>

                    <Card className="gap-4">
                        <CardHeader>
                            <CardTitle className="text-sm">Team</CardTitle>
                            <CardAction className="text-xs text-muted-foreground">
                                {team.length} {team.length === 1 ? 'person' : 'people'}
                            </CardAction>
                        </CardHeader>
                        <CardContent>
                            <ul className="space-y-3">
                                {(allTeam ? team : team.slice(0, 5)).map((m) => (
                                    <li key={m.id} className="flex items-center gap-3">
                                        <Avatar className="size-8">
                                            <AvatarFallback>{initials(m.name)}</AvatarFallback>
                                        </Avatar>
                                        <div className="min-w-0 flex-1">
                                            <p className="truncate text-xs font-medium">{m.name}</p>
                                            <p className="truncate text-xs text-muted-foreground">{m.email}</p>
                                        </div>
                                        {ROLE[m.role] && <Badge variant={m.role === 'owner' ? 'brand' : 'secondary'}>{ROLE[m.role]}</Badge>}
                                    </li>
                                ))}
                            </ul>
                            {team.length > 5 && (
                                <Button variant="link" size="sm" className="mt-3 h-auto px-0 text-xs" onClick={() => setAllTeam((v) => !v)}>
                                    {allTeam ? 'Show fewer' : `Show ${team.length - 5} more`}
                                </Button>
                            )}
                        </CardContent>
                    </Card>
                </div>
            </div>
        </AppLayout>
    );
}

function Row({ label, children }: { label: string; children: React.ReactNode }) {
    return (
        <div className="flex justify-between gap-3">
            <dt className="text-muted-foreground">{label}</dt>
            <dd className="text-right font-medium tabular-nums">{children}</dd>
        </div>
    );
}
