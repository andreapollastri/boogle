import { Link, usePoll } from '@inertiajs/react';
import { CircleCheckBigIcon, LoaderCircleIcon } from 'lucide-react';
import { useEffect, type ReactNode } from 'react';
import { route } from 'ziggy-js';

import { CodeBlock } from '@/components/code-block';
import { CopyField } from '@/components/copy-button';
import { ProjectHeader, projectCrumbs } from '@/components/project-header';
import { Alert, AlertDescription, AlertTitle } from '@/components/ui/alert';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Tabs, TabsContent, TabsList, TabsTrigger } from '@/components/ui/tabs';
import AppLayout from '@/layouts/app-layout';
import type { ProjectHeader as Header } from '@/types';

interface Props {
    project: Header;
    credentials: { key: string; token: string; endpoint: string };
    received: boolean;
}

const LARAVEL_11 = `use Boogle\\Facade as Boogle;
use Illuminate\\Foundation\\Configuration\\Exceptions;

->withExceptions(function (Exceptions $exceptions): void {
    Boogle::registerExceptionHandler($exceptions);
})`;

const LARAVEL_10 = `use Boogle\\Facade as Boogle;
use Throwable;

public function register(): void
{
    $this->reportable(function (Throwable $e) {
        Boogle::handle($e);
    });
}`;

function Step({ n, title, description, children }: { n: number; title: string; description: ReactNode; children: ReactNode }) {
    return (
        <li className="relative grid grid-cols-[2rem_1fr] gap-x-4">
            <span className="z-10 flex size-8 items-center justify-center rounded-full border bg-background text-sm font-semibold tabular-nums">{n}</span>
            <div className="min-w-0 pb-8">
                <h3 className="pt-1 text-sm font-semibold">{title}</h3>
                <p className="mt-0.5 mb-3 text-sm text-muted-foreground">{description}</p>
                {children}
            </div>
        </li>
    );
}

export default function Installation({ project, credentials, received }: Props) {
    // Until the first exception arrives, look for it every few seconds.
    const { stop } = usePoll(4000, { only: ['received', 'project'] }, { autoStart: !received });
    useEffect(() => {
        if (received) stop();
    }, [received, stop]);

    const env = `BOOGLE_KEY=${credentials.token}\nBOOGLE_PROJECT_KEY=${credentials.key}\nBOOGLE_SERVER=${credentials.endpoint}`;

    return (
        <AppLayout title={`Installation — ${project.title}`} breadcrumbs={projectCrumbs(project, 'Installation')}>
            <ProjectHeader project={project} active="installation" />

            <div className="grid grid-cols-1 gap-6 xl:grid-cols-3">
                <div className="min-w-0 xl:col-span-2">
                    <ol className="relative before:absolute before:top-4 before:bottom-8 before:left-4 before:w-px before:bg-border">
                        <Step n={1} title="Install the client" description="In the Laravel application you want to watch.">
                            <CodeBlock code={'composer require andreapollastri/boogle-client\nphp artisan boogle:install'} />
                        </Step>
                        <Step n={2} title="Add the credentials to its .env" description="The token belongs to this project only, and you can replace it from Settings.">
                            <CodeBlock code={env} title=".env" />
                        </Step>
                        <Step n={3} title="Report the exceptions" description="Register the reporter where your Laravel version handles exceptions.">
                            <Tabs defaultValue="l11">
                                <TabsList>
                                    <TabsTrigger value="l11">Laravel 11 and later</TabsTrigger>
                                    <TabsTrigger value="l10">Laravel 9 / 10</TabsTrigger>
                                </TabsList>
                                <TabsContent value="l11">
                                    <CodeBlock code={LARAVEL_11} title="bootstrap/app.php" />
                                </TabsContent>
                                <TabsContent value="l10">
                                    <CodeBlock code={LARAVEL_10} title="app/Exceptions/Handler.php" />
                                </TabsContent>
                            </Tabs>
                        </Step>
                        <Step n={4} title="Send a test exception" description="With a queue worker running here, it shows up in this project within seconds.">
                            <CodeBlock code="php artisan boogle:test" />
                            <div className="mt-4">
                                {received ? (
                                    <Alert>
                                        <CircleCheckBigIcon className="text-emerald-600 dark:text-emerald-400" />
                                        <AlertTitle>Boogle is receiving this project’s exceptions</AlertTitle>
                                        <AlertDescription>
                                            <Button asChild variant="link" className="h-auto p-0">
                                                <Link href={route('panel.projects.exceptions.index', project.id)}>Open the exceptions →</Link>
                                            </Button>
                                        </AlertDescription>
                                    </Alert>
                                ) : (
                                    <div className="flex items-center gap-2.5 rounded-lg border border-dashed px-4 py-3 text-sm text-muted-foreground">
                                        <LoaderCircleIcon className="size-4 animate-spin" />
                                        Waiting for the first exception…
                                    </div>
                                )}
                            </div>
                        </Step>
                    </ol>
                </div>

                <div className="space-y-6">
                    <Card>
                        <CardHeader>
                            <CardTitle className="text-sm">Credentials</CardTitle>
                        </CardHeader>
                        <CardContent className="space-y-4 text-xs">
                            <div className="space-y-1.5">
                                <p className="text-muted-foreground">Project key · BOOGLE_PROJECT_KEY</p>
                                <CopyField value={credentials.key} />
                            </div>
                            <div className="space-y-1.5">
                                <p className="text-muted-foreground">API token · BOOGLE_KEY</p>
                                <CopyField value={credentials.token} mask />
                            </div>
                            <div className="space-y-1.5">
                                <p className="text-muted-foreground">Endpoint · BOOGLE_SERVER</p>
                                <CopyField value={credentials.endpoint} />
                            </div>
                        </CardContent>
                    </Card>

                    <Alert variant="info">
                        <AlertTitle>Only allowed environments report</AlertTitle>
                        <AlertDescription>
                            <p>
                                The client reports from <span className="font-mono">production</span> by default. Change <span className="font-mono">environments</span> in{' '}
                                <span className="font-mono">config/boogle.php</span> of the app to try it elsewhere.
                            </p>
                        </AlertDescription>
                    </Alert>
                </div>
            </div>
        </AppLayout>
    );
}
