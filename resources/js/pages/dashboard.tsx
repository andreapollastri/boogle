import { Link, usePage } from '@inertiajs/react';
import { ActivityIcon, CircleCheckBigIcon, FolderIcon, PartyPopperIcon, TriangleAlertIcon, WifiOffIcon } from 'lucide-react';
import { lazy, Suspense } from 'react';
import { route } from 'ziggy-js';

import { ExceptionList } from '@/components/exception-list';
import { EmptyState, Kbd, PageHeader } from '@/components/page-header';
import { StatCard } from '@/components/stat-card';
import { HealthDot } from '@/components/status';
import { TimeAgo } from '@/components/time';
import { Card, CardAction, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';
import { Skeleton } from '@/components/ui/skeleton';
import AppLayout from '@/layouts/app-layout';
import { number } from '@/lib/format';
import { plural } from '@/lib/utils';
import type { DailyActivity, ExceptionRow, ProjectCard, SharedData } from '@/types';

const ActivityChart = lazy(() => import('@/components/activity-chart'));

interface Props {
    stats: { projects: number; open: number; unresolved: number; offline: number; last_24h: number };
    activity: DailyActivity[];
    recent: ExceptionRow[];
    attention: ProjectCard[];
}

export default function Dashboard({ stats, activity, recent, attention }: Props) {
    const { auth } = usePage<SharedData>().props;
    const firstName = auth.user?.name.split(' ')[0];
    const total14 = activity.reduce((sum, d) => sum + d.total, 0);

    return (
        <AppLayout title="Dashboard" breadcrumbs={[{ title: 'Dashboard' }]}>
            <PageHeader
                title={`Welcome back${firstName ? `, ${firstName}` : ''}`}
                description={
                    stats.offline > 0
                        ? `${plural(stats.offline, 'project')} offline right now.`
                        : stats.open > 0
                          ? `${plural(stats.open, 'exception')} nobody has looked at yet.`
                          : 'Everything is quiet.'
                }
            />

            <div className="grid grid-cols-2 gap-3 lg:grid-cols-4 lg:gap-4">
                <StatCard
                    label="Projects"
                    value={number(stats.projects)}
                    icon={<FolderIcon />}
                    href={route('panel.projects.index')}
                    hint={stats.offline ? `${stats.offline} offline right now` : 'All monitored projects online'}
                />
                <StatCard
                    label="Open exceptions"
                    value={number(stats.open)}
                    icon={<TriangleAlertIcon />}
                    tone={stats.open ? 'danger' : 'success'}
                    hint={`${number(stats.unresolved)} unresolved in total`}
                />
                <StatCard label="Offline now" value={number(stats.offline)} icon={<WifiOffIcon />} tone={stats.offline ? 'danger' : 'success'} hint="Uptime checks failing" />
                <StatCard label="Last 24 hours" value={number(stats.last_24h)} icon={<ActivityIcon />} hint="Exceptions received" />
            </div>

            <div className="mt-6 grid grid-cols-1 gap-6 xl:grid-cols-3">
                <div className="min-w-0 space-y-6 xl:col-span-2">
                    <Card className="gap-4">
                        <CardHeader>
                            <CardTitle className="text-sm">Activity</CardTitle>
                            <CardDescription className="text-xs">Exceptions received per day, last 14 days</CardDescription>
                            <CardAction className="flex items-center gap-4 text-xs text-muted-foreground">
                                <span className="inline-flex items-center gap-1.5">
                                    <span className="size-2 rounded-[2px] bg-chart-1" /> Exceptions
                                </span>
                                <span className="inline-flex items-center gap-1.5">
                                    <span className="size-2 rounded-[2px] bg-chart-2" /> Outages
                                </span>
                            </CardAction>
                        </CardHeader>
                        <CardContent>
                            {total14 === 0 ? (
                                <EmptyState icon={<ActivityIcon />} title="No exceptions in the last 14 days" className="py-10" />
                            ) : (
                                <Suspense fallback={<Skeleton className="h-[180px] w-full" />}>
                                    <ActivityChart data={activity} />
                                </Suspense>
                            )}
                        </CardContent>
                    </Card>

                    <Card className="gap-0 overflow-hidden pb-0">
                        <CardHeader className="border-b pb-4">
                            <CardTitle className="text-sm">Latest exceptions</CardTitle>
                            <CardDescription className="text-xs">Across all your projects</CardDescription>
                        </CardHeader>
                        {recent.length === 0 ? (
                            <EmptyState icon={<PartyPopperIcon />} title="No exceptions yet" description="When an app reports one, it shows up here." />
                        ) : (
                            <ExceptionList items={recent} showProject />
                        )}
                    </Card>
                </div>

                <div className="space-y-6">
                    <Card className="gap-0 overflow-hidden pb-0">
                        <CardHeader className="border-b pb-4">
                            <CardTitle className="text-sm">Needs attention</CardTitle>
                            <CardDescription className="text-xs">Offline, or with unresolved exceptions</CardDescription>
                            <CardAction className="text-xs text-muted-foreground tabular-nums">
                                {attention.length} of {stats.projects}
                            </CardAction>
                        </CardHeader>
                        {attention.length === 0 ? (
                            <EmptyState icon={<CircleCheckBigIcon />} title="All clear" description="Every project is online, with nothing left to triage." />
                        ) : (
                            <ul className="divide-y">
                                {attention.map((p) => (
                                    <li key={p.id}>
                                        <Link
                                            href={
                                                p.is_offline
                                                    ? route('panel.projects.show', p.id)
                                                    : route('panel.projects.exceptions.index', { project: p.id, status: p.open_count ? 'OPEN' : 'READ' })
                                            }
                                            className="flex items-center gap-3 px-6 py-3 transition-colors hover:bg-muted/50"
                                        >
                                            <HealthDot health={p.is_offline ? 'offline' : 'warning'} />
                                            <span className="min-w-0 flex-1">
                                                <span className="block truncate text-sm font-medium">{p.title}</span>
                                                <span className="block truncate text-xs text-muted-foreground">
                                                    {p.is_offline && <span className="font-medium text-red-600 dark:text-red-400">Offline · </span>}
                                                    {p.unresolved_count} unresolved
                                                    {p.last_error_at && (
                                                        <>
                                                            {' · last '}
                                                            <TimeAgo value={p.last_error_at} short />
                                                        </>
                                                    )}
                                                </span>
                                            </span>
                                            {p.open_count > 0 && (
                                                <span className="rounded-full bg-status-open/10 px-2 py-0.5 text-[11px] font-semibold text-red-700 tabular-nums dark:text-red-300">
                                                    {p.open_count} open
                                                </span>
                                            )}
                                        </Link>
                                    </li>
                                ))}
                            </ul>
                        )}
                    </Card>

                    <Card className="gap-3">
                        <CardHeader>
                            <CardTitle className="text-sm">Keyboard</CardTitle>
                        </CardHeader>
                        <CardContent>
                            <ul className="space-y-2.5 text-xs text-muted-foreground">
                                <li className="flex items-center gap-2">
                                    <Kbd>⌘K</Kbd> jump to any project or issue code
                                </li>
                                <li className="flex items-center gap-2">
                                    <Kbd>/</Kbd> search the list you are on
                                </li>
                                <li className="flex items-center gap-2">
                                    <Kbd>J</Kbd>
                                    <Kbd>K</Kbd> older / newer exception while triaging
                                </li>
                                <li className="flex items-center gap-2">
                                    <Kbd>U</Kbd> back to the list
                                </li>
                            </ul>
                        </CardContent>
                    </Card>
                </div>
            </div>
        </AppLayout>
    );
}
