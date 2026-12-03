import { router } from '@inertiajs/react';
import { ArrowUpCircleIcon, CircleCheckBigIcon, ExternalLinkIcon, LoaderCircleIcon, RefreshCwIcon, TriangleAlertIcon } from 'lucide-react';
import { useEffect, useState } from 'react';
import { route } from 'ziggy-js';

import { ConfirmAction } from '@/components/confirm-action';
import { PageHeader } from '@/components/page-header';
import { TimeAgo } from '@/components/time';
import { Alert, AlertDescription, AlertTitle } from '@/components/ui/alert';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardAction, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';
import { Collapsible, CollapsibleContent, CollapsibleTrigger } from '@/components/ui/collapsible';
import { Switch } from '@/components/ui/switch';
import { ToggleGroup, ToggleGroupItem } from '@/components/ui/toggle-group';
import AppLayout from '@/layouts/app-layout';

interface Props {
    version: string;
    installed: { build: string; url: string };
    newest: { build: string; url: string } | null;
    available: string | null;
    waiting: string | null;
    checkedAt: string | null;
    channel: 'stable' | 'beta';
    automatic: boolean;
    time: string;
    enabled: boolean;
    managed: boolean;
    schedulerRunning: boolean;
    busy: boolean;
    running: boolean;
    message: string | null;
    last: { status: string; message: string | null; finished_at: string | null; automatic: boolean; log: string[] } | null;
}

const LAST: Record<string, [string, 'success' | 'destructive' | 'secondary']> = {
    ok: ['Updated', 'success'],
    'up-to-date': ['Up to date', 'success'],
    failed: ['Failed', 'destructive'],
};

export default function Updates(props: Props) {
    const { managed, busy } = props;
    const [checking, setChecking] = useState(false);

    return (
        <AppLayout title="Updates" breadcrumbs={[{ title: 'Updates' }]}>
            <PageHeader
                title="Updates"
                description="The release Boogle runs, the builds it follows and its nightly update."
                actions={
                    <>
                        <Button
                            variant="outline"
                            size="sm"
                            disabled={!managed || checking}
                            onClick={() => router.post(route('panel.updates.check'), {}, { preserveScroll: true, onStart: () => setChecking(true), onFinish: () => setChecking(false) })}
                        >
                            {checking ? <LoaderCircleIcon className="animate-spin" /> : <RefreshCwIcon />}
                            Check now
                        </Button>
                        <ConfirmAction
                            href={route('panel.updates.update')}
                            method="post"
                            data={{ force: 1 }}
                            title="Force an update now?"
                            description="Boogle installs the newest build of its channel even when it is the one already running, with the same database backup and rollback as every update. It never goes back to an older build."
                            confirm="Force update"
                            trigger={
                                <Button variant="outline" size="sm" disabled={!managed || busy}>
                                    Force update
                                </Button>
                            }
                        />
                        {props.available && (
                            <ConfirmAction
                                href={route('panel.updates.update')}
                                method="post"
                                title={`Update Boogle to ${props.available}?`}
                                description="It backs up the database, installs and migrates the new build, and puts everything back if a step fails. Boogle is in maintenance for a moment."
                                confirm={`Update to ${props.available}`}
                                trigger={
                                    <Button size="sm" disabled={!managed || busy}>
                                        <ArrowUpCircleIcon />
                                        Update to {props.available}
                                    </Button>
                                }
                            />
                        )}
                    </>
                }
            />

            <div className="space-y-5">
                {!managed ? (
                    <Alert>
                        <AlertDescription>
                            {!props.enabled ? (
                                <p>
                                    Updates are off on this installation (a local environment, or <code className="font-mono">APP_UPDATES=false</code>): update it with git.
                                </p>
                            ) : (
                                <p>
                                    Boogle updates itself when it is a git checkout, or a release of a deploy (<code className="font-mono">releases/</code>,{' '}
                                    <code className="font-mono">current</code>, <code className="font-mono">shared/</code>, as Cipi and Deployer make them). This installation is neither:
                                    update it the way it was installed.
                                </p>
                            )}
                        </AlertDescription>
                    </Alert>
                ) : (
                    !props.schedulerRunning && (
                        <Alert variant="warning">
                            <TriangleAlertIcon />
                            <AlertTitle>The scheduler has not run in the last few minutes</AlertTitle>
                            <AlertDescription>
                                <p>
                                    Updates asked for here, and the nightly one, start from it: add <code className="font-mono">* * * * * php artisan schedule:run</code> to the
                                    crontab of the user that runs Boogle.
                                </p>
                            </AlertDescription>
                        </Alert>
                    )
                )}

                {busy && <Progress initial={props.running ? (props.message ?? 'The update is running…') : 'The update starts within a minute…'} />}

                <div className="grid gap-5 lg:grid-cols-3">
                    <Card className="gap-2">
                        <CardHeader>
                            <CardDescription className="text-xs font-medium">Installed</CardDescription>
                            <CardTitle className="text-2xl tracking-tight">{props.version}</CardTitle>
                        </CardHeader>
                        <CardContent className="text-xs text-muted-foreground">
                            Build{' '}
                            <a href={props.installed.url} target="_blank" rel="noopener" className="inline-flex items-center gap-1 font-mono text-foreground hover:underline">
                                {props.installed.build}
                                <ExternalLinkIcon className="size-3" />
                            </a>
                        </CardContent>
                    </Card>

                    <Card className="gap-2">
                        <CardHeader>
                            <CardDescription className="text-xs font-medium">{props.channel === 'beta' ? 'Newest on main' : 'Newest release'}</CardDescription>
                            <CardTitle className="flex items-center gap-2 text-2xl tracking-tight">
                                {props.newest ? (
                                    <a href={props.newest.url} target="_blank" rel="noopener" className="hover:underline">
                                        {props.newest.build}
                                    </a>
                                ) : (
                                    <span className="text-muted-foreground">—</span>
                                )}
                                {props.available ? (
                                    <Badge variant="warning">update available</Badge>
                                ) : (
                                    props.checkedAt && !props.waiting && <Badge variant="success">up to date</Badge>
                                )}
                            </CardTitle>
                        </CardHeader>
                        <CardContent className="space-y-1.5 text-xs text-muted-foreground">
                            <p>{props.checkedAt ? <>Checked <TimeAgo value={props.checkedAt} /></> : 'Not checked yet'}</p>
                            {props.waiting && <p className="text-foreground">{props.waiting}</p>}
                        </CardContent>
                    </Card>

                    <Card className="gap-2">
                        <CardHeader>
                            <CardDescription className="text-xs font-medium">Automatic updates</CardDescription>
                            <CardTitle className="text-base">{props.automatic ? `Every night at ${props.time}` : 'Off'}</CardTitle>
                            <CardAction>
                                <Switch
                                    checked={props.automatic}
                                    disabled={!managed}
                                    onCheckedChange={(on) => router.patch(route('panel.updates.automatic'), { auto: on }, { preserveScroll: true })}
                                    aria-label="Automatic updates"
                                />
                            </CardAction>
                        </CardHeader>
                        <CardContent className="text-xs text-muted-foreground">The nightly run installs the newest build of the channel, when there is one.</CardContent>
                    </Card>
                </div>

                <Card className="gap-4">
                    <CardHeader>
                        <CardTitle className="text-sm">Channel</CardTitle>
                        <CardDescription className="text-xs">
                            {props.channel === 'beta'
                                ? 'Beta: Boogle follows the main branch and installs every new commit on it, before it becomes a release.'
                                : 'Stable: Boogle installs the release tags (MAJOR.MINOR.PATCH) and nothing in between.'}
                        </CardDescription>
                        <CardAction>
                            <ToggleGroup
                                type="single"
                                value={props.channel}
                                disabled={!managed || busy}
                                onValueChange={(v) => v && v !== props.channel && router.patch(route('panel.updates.channel'), { channel: v }, { preserveScroll: true })}
                            >
                                <ToggleGroupItem value="stable">Stable releases</ToggleGroupItem>
                                <ToggleGroupItem value="beta">Beta · main</ToggleGroupItem>
                            </ToggleGroup>
                        </CardAction>
                    </CardHeader>
                    <CardContent className="text-xs text-muted-foreground">Neither channel goes backwards: back on stable after beta, Boogle keeps its main build until a release contains it.</CardContent>
                </Card>

                {props.last && (
                    <Card className="gap-4">
                        <CardHeader>
                            <CardTitle className="flex items-center gap-2 text-sm">
                                Last update
                                <Badge variant={LAST[props.last.status]?.[1] ?? 'secondary'}>{LAST[props.last.status]?.[0] ?? props.last.status}</Badge>
                                {props.last.automatic && <span className="text-xs font-normal text-muted-foreground">nightly</span>}
                            </CardTitle>
                            <CardAction className="text-xs text-muted-foreground">{props.last.finished_at && <TimeAgo value={props.last.finished_at} />}</CardAction>
                        </CardHeader>
                        <CardContent className="space-y-3">
                            {props.last.message && <p className="text-sm">{props.last.message}</p>}
                            {props.last.log.length > 0 && (
                                <Collapsible defaultOpen={props.last.status === 'failed'}>
                                    <CollapsibleTrigger asChild>
                                        <Button variant="link" size="sm" className="h-auto px-0 text-xs">
                                            Show the log
                                        </Button>
                                    </CollapsibleTrigger>
                                    <CollapsibleContent>
                                        <pre className="mt-2 max-h-96 overflow-auto rounded-lg bg-zinc-950 p-3 font-mono text-[11px] leading-relaxed text-zinc-100">{props.last.log.join('\n')}</pre>
                                    </CollapsibleContent>
                                </Collapsible>
                            )}
                            {props.last.status === 'failed' && (
                                <p className="text-xs text-muted-foreground">The previous build and its database are back in place. The full log is in storage/app/updates/update.log.</p>
                            )}
                        </CardContent>
                    </Card>
                )}

                <p className="flex items-start gap-2 text-xs text-muted-foreground">
                    <CircleCheckBigIcon className="mt-0.5 size-3.5 shrink-0" />
                    Each update backs up the database, installs the new build (in place for a git checkout, next to the running release for a deploy), installs its dependencies,
                    migrates and checks that Boogle boots; if a step fails, the previous build and the database come back.
                </p>
            </div>
        </AppLayout>
    );
}

/** While an update is asked for or running: its progress, then a reload when it is done. */
function Progress({ initial }: { initial: string }) {
    const [message, setMessage] = useState(initial);

    useEffect(() => {
        const timer = window.setInterval(async () => {
            try {
                const response = await fetch(route('panel.updates.status'), { headers: { Accept: 'application/json' } });
                if (!response.ok) {
                    setMessage('Boogle is switching to the new build…');
                    return;
                }
                const status = (await response.json()) as { busy: boolean; status: string | null; message: string | null };
                if (!status.busy) {
                    window.location.reload();
                    return;
                }
                if (status.status === 'running' && status.message) setMessage(status.message);
            } catch {
                setMessage('Boogle is switching to the new build…');
            }
        }, 3000);

        return () => window.clearInterval(timer);
    }, []);

    return (
        <Alert variant="info" role="status">
            <LoaderCircleIcon className="animate-spin" />
            <AlertTitle>{message}</AlertTitle>
            <AlertDescription>This page reloads itself when it is done.</AlertDescription>
        </Alert>
    );
}
