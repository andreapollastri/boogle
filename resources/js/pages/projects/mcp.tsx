import { router } from '@inertiajs/react';
import { BotIcon, KeyRoundIcon, LoaderCircleIcon, ShieldCheckIcon, Trash2Icon } from 'lucide-react';
import { useState, type ReactNode } from 'react';
import { route } from 'ziggy-js';

import { CodeBlock } from '@/components/code-block';
import { ConfirmAction } from '@/components/confirm-action';
import { CopyField } from '@/components/copy-button';
import { ProjectHeader, projectCrumbs } from '@/components/project-header';
import { TimeAgo } from '@/components/time';
import { Alert, AlertDescription, AlertTitle } from '@/components/ui/alert';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';
import { Tabs, TabsContent, TabsList, TabsTrigger } from '@/components/ui/tabs';
import AppLayout from '@/layouts/app-layout';
import type { ApiToken, ProjectHeader as Header } from '@/types';

interface Props {
    project: Header;
    endpoint: string;
    accountEndpoint: string;
    tokens: ApiToken[];
    plainToken: string | null;
    example: string;
    privacy: { request: 'full' | 'shape' | 'none'; user: boolean; headers: boolean; session: boolean };
}

const TOOLS: [string, string][] = [
    ['project-overview', 'Health, uptime, exceptions by status, the trend and the most frequent errors'],
    ['uptime-report', 'Uptime day by day and the outages on record'],
    ['list-issues', 'Exceptions and outages, filtered and grouped by error'],
    ['get-issue', 'One exception: trace, request, occurrences, history, earlier fixes'],
    ['issue-history', 'What was fixed and how, and whether an error came back'],
    ['prepare-fix', 'The brief to fix an exception in the repository'],
    ['update-issue-status', 'Open, Read, Fixed or Done, with a note'],
];

const ask = (issue: string) => [
    'What broke in the last 24 hours?',
    `Fix ${issue}.`,
    'Triage the unresolved issues and tell me what to fix first.',
    `Was ${issue} fixed before? What did we do?`,
    'How was the uptime this month?',
];

const REQUEST: Record<Props['privacy']['request'], string> = {
    full: 'The failed request as it was sent (address, query string, payload), to reproduce it.',
    shape: 'The names of the fields of the failed request and the kind of each value, without the values.',
    none: 'Of the failed request, the method and the path only.',
};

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

export default function ProjectMcp({ project, endpoint, accountEndpoint, tokens, plainToken, example, privacy }: Props) {
    const [creating, setCreating] = useState(false);
    const token = plainToken ?? 'YOUR_TOKEN';
    const name = 'boogle';

    const createToken = () =>
        router.post(
            route('panel.profile.api-tokens.store'),
            { token_name: `MCP · ${project.title}`, access: 'project', project_id: project.id },
            { preserveScroll: true, onStart: () => setCreating(true), onFinish: () => setCreating(false) },
        );

    const claude = `claude mcp add --transport http ${name} ${endpoint} \\\n  --header "Authorization: Bearer ${token}"`;
    const cursor = JSON.stringify({ mcpServers: { [name]: { url: endpoint, headers: { Authorization: `Bearer ${token}` } } } }, null, 2);
    const vscode = JSON.stringify({ servers: { [name]: { type: 'http', url: endpoint, headers: { Authorization: `Bearer ${token}` } } } }, null, 2);

    return (
        <AppLayout title={`MCP — ${project.title}`} breadcrumbs={projectCrumbs(project, 'MCP')}>
            <ProjectHeader project={project} active="mcp" />

            <div className="grid grid-cols-1 gap-6 xl:grid-cols-3">
                <div className="min-w-0 xl:col-span-2">
                    <ol className="relative before:absolute before:top-4 before:bottom-8 before:left-4 before:w-px before:bg-border">
                        <Step
                            n={1}
                            title="Make a token for this project"
                            description="It is yours, it opens the MCP server of this project and nothing else, and what is done with it goes into the history under your name."
                        >
                            {plainToken ? (
                                <Alert variant="warning">
                                    <KeyRoundIcon />
                                    <AlertTitle>Copy the new token now</AlertTitle>
                                    <AlertDescription className="w-full">
                                        <p>It is shown only once, and it is already in the snippets below.</p>
                                        <CopyField value={plainToken} className="mt-1 w-full" />
                                    </AlertDescription>
                                </Alert>
                            ) : (
                                <Button type="button" onClick={createToken} disabled={creating}>
                                    {creating ? <LoaderCircleIcon className="animate-spin" /> : <KeyRoundIcon />}
                                    Create a token
                                </Button>
                            )}
                        </Step>

                        <Step
                            n={2}
                            title="Add the server to your AI client"
                            description="In the repository of the application this project watches: the paths in the stack traces are then paths the client can open."
                        >
                            <Tabs defaultValue="claude">
                                <TabsList>
                                    <TabsTrigger value="claude">Claude Code</TabsTrigger>
                                    <TabsTrigger value="cursor">Cursor</TabsTrigger>
                                    <TabsTrigger value="vscode">VS Code</TabsTrigger>
                                </TabsList>
                                <TabsContent value="claude">
                                    <CodeBlock code={claude} />
                                </TabsContent>
                                <TabsContent value="cursor">
                                    <CodeBlock code={cursor} title=".cursor/mcp.json" />
                                </TabsContent>
                                <TabsContent value="vscode">
                                    <CodeBlock code={vscode} title=".vscode/mcp.json" />
                                </TabsContent>
                            </Tabs>
                            <p className="mt-3 text-xs text-muted-foreground">
                                Any client that speaks MCP over HTTP works the same way: the address above and the token as a Bearer token. Keep the token out of the
                                repository.
                            </p>
                        </Step>

                        <Step n={3} title="Ask" description="In plain words: the client picks the tools.">
                            <ul className="space-y-1.5">
                                {ask(example).map((line) => (
                                    <li key={line} className="flex items-start gap-2.5 rounded-lg border px-3.5 py-2.5 text-sm">
                                        <BotIcon className="mt-0.5 size-4 shrink-0 text-muted-foreground" />
                                        {line}
                                    </li>
                                ))}
                            </ul>
                        </Step>
                    </ol>
                </div>

                <div className="space-y-6">
                    <Card>
                        <CardHeader>
                            <CardTitle className="text-sm">Endpoints</CardTitle>
                        </CardHeader>
                        <CardContent className="space-y-4 text-xs">
                            <div className="space-y-1.5">
                                <p className="text-muted-foreground">This project only</p>
                                <CopyField value={endpoint} />
                            </div>
                            <div className="space-y-1.5">
                                <p className="text-muted-foreground">Every project you can open</p>
                                <CopyField value={accountEndpoint} />
                            </div>
                        </CardContent>
                    </Card>

                    <Card>
                        <CardHeader>
                            <CardTitle className="text-sm">Tools</CardTitle>
                            <CardDescription className="text-xs">What the client can do here. Two prompts come with them: fix-issue and triage.</CardDescription>
                        </CardHeader>
                        <CardContent>
                            <ul className="space-y-2.5">
                                {TOOLS.map(([tool, what]) => (
                                    <li key={tool} className="text-xs">
                                        <span className="font-mono font-medium">{tool}</span>
                                        <p className="text-muted-foreground">{what}</p>
                                    </li>
                                ))}
                            </ul>
                        </CardContent>
                    </Card>

                    <Alert variant="info">
                        <ShieldCheckIcon />
                        <AlertTitle>What leaves this server</AlertTitle>
                        <AlertDescription>
                            <ul className="list-disc space-y-1 pl-4">
                                <li>The exception, its trace and the runtime.</li>
                                <li>{REQUEST[privacy.request]}</li>
                                <li>{privacy.user ? 'The affected user and the IP address.' : 'Never the affected user or the IP address.'}</li>
                                <li>
                                    Never cookies or credentials in headers
                                    {privacy.headers || privacy.session ? '.' : ', and no headers or session at all.'}
                                </li>
                            </ul>
                        </AlertDescription>
                    </Alert>

                    {tokens.length > 0 && (
                        <Card>
                            <CardHeader>
                                <CardTitle className="text-sm">Your tokens for this project</CardTitle>
                            </CardHeader>
                            <CardContent>
                                <ul className="divide-y rounded-lg border">
                                    {tokens.map((item) => (
                                        <li key={item.id} className="flex items-center gap-3 px-3 py-2.5">
                                            <div className="min-w-0 flex-1">
                                                <p className="truncate text-xs font-medium">{item.name}</p>
                                                <p className="text-xs text-muted-foreground">
                                                    {item.last_used_at ? (
                                                        <>
                                                            Last used <TimeAgo value={item.last_used_at} />
                                                        </>
                                                    ) : (
                                                        'Never used'
                                                    )}
                                                </p>
                                            </div>
                                            <ConfirmAction
                                                href={route('panel.profile.api-tokens.destroy', item.id)}
                                                destructive
                                                title={`Revoke “${item.name}”?`}
                                                description="The AI client that uses it stops working right away."
                                                confirm="Revoke"
                                                trigger={
                                                    <Button variant="ghost" size="icon-xs" className="hover:text-destructive" aria-label={`Revoke ${item.name}`}>
                                                        <Trash2Icon />
                                                    </Button>
                                                }
                                            />
                                        </li>
                                    ))}
                                </ul>
                            </CardContent>
                        </Card>
                    )}
                </div>
            </div>
        </AppLayout>
    );
}
