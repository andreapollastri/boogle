import { Head, Link, usePage } from '@inertiajs/react';
import { ArrowLeftIcon, ChevronRightIcon, LockIcon } from 'lucide-react';
import { Fragment } from 'react';

import { AppLogo } from '@/components/app-logo';
import { CopyButton } from '@/components/copy-button';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Collapsible, CollapsibleContent, CollapsibleTrigger } from '@/components/ui/collapsible';
import { Toaster } from '@/components/ui/sonner';
import { TooltipProvider } from '@/components/ui/tooltip';
import { cn } from '@/lib/utils';
import type { SharedData } from '@/types';

/* A small reader of public/openapi.json: no third-party script, in the panel's look. */

type Schema = {
    type?: string;
    format?: string;
    enum?: string[];
    nullable?: boolean;
    description?: string;
    properties?: Record<string, Schema>;
    required?: string[];
    items?: Schema;
    $ref?: string;
    maxLength?: number;
};

type Operation = {
    tags?: string[];
    summary?: string;
    description?: string;
    security?: unknown[];
    parameters?: { name: string; in: string; required?: boolean; description?: string; schema?: Schema }[];
    requestBody?: { required?: boolean; content?: Record<string, { schema?: Schema; example?: unknown }> };
    responses?: Record<string, { description?: string; content?: Record<string, { schema?: Schema; example?: unknown }> }>;
};

type Spec = {
    info?: { title?: string; version?: string; description?: string };
    tags?: { name: string; description?: string }[];
    components?: { schemas?: Record<string, Schema> };
    security?: unknown[];
    paths?: Record<string, Record<string, Operation>>;
};

const METHOD: Record<string, string> = {
    get: 'bg-emerald-500/10 text-emerald-700 dark:text-emerald-300',
    post: 'bg-sky-500/10 text-sky-700 dark:text-sky-300',
    patch: 'bg-amber-500/10 text-amber-800 dark:text-amber-200',
    put: 'bg-amber-500/10 text-amber-800 dark:text-amber-200',
    delete: 'bg-red-500/10 text-red-700 dark:text-red-300',
};

const slug = (method: string, path: string) => `${method}-${path}`.replace(/[^a-z0-9]+/gi, '-').replace(/^-|-$/g, '').toLowerCase();

function inline(text: string) {
    return text.split(/(`[^`]+`|\*\*[^*]+\*\*)/g).map((part, i) =>
        part.startsWith('`') ? (
            <code key={i} className="rounded bg-muted px-1 py-0.5 font-mono text-[0.85em]">
                {part.slice(1, -1)}
            </code>
        ) : part.startsWith('**') ? (
            <strong key={i}>{part.slice(2, -2)}</strong>
        ) : (
            <Fragment key={i}>{part}</Fragment>
        ),
    );
}

export default function ApiDocs({ spec }: { spec: Spec }) {
    const { auth } = usePage<SharedData>().props;
    const schemas = spec.components?.schemas ?? {};
    const resolve = (schema?: Schema): Schema | undefined => (schema?.$ref ? schemas[schema.$ref.split('/').pop()!] : schema);
    const base = typeof window !== 'undefined' ? window.location.origin : '';

    const operations = Object.entries(spec.paths ?? {}).flatMap(([path, ops]) =>
        Object.entries(ops)
            .filter(([, op]) => op && typeof op === 'object' && 'responses' in op)
            .map(([method, op]) => ({ path, method, op, id: slug(method, path) })),
    );
    const tags = (spec.tags ?? []).map((t) => ({ ...t, ops: operations.filter((o) => o.op.tags?.includes(t.name)) })).filter((t) => t.ops.length);

    return (
        <TooltipProvider>
            <Head title="API reference" />
            <div className="min-h-svh bg-background">
                <header className="sticky top-0 z-30 border-b bg-background/85 backdrop-blur">
                    <div className="mx-auto flex h-14 max-w-7xl items-center gap-3 px-6">
                        <AppLogo />
                        <span className="text-muted-foreground">/</span>
                        <span className="text-sm font-medium">API reference</span>
                        <Badge variant="outline" className="font-mono">
                            v{spec.info?.version}
                        </Badge>
                        <div className="ml-auto flex items-center gap-2">
                            <Button variant="ghost" size="sm" asChild>
                                <a href="/openapi.json">openapi.json</a>
                            </Button>
                            <Button variant="outline" size="sm" asChild>
                                <Link href={auth.user ? '/dashboard' : '/login'}>
                                    <ArrowLeftIcon />
                                    {auth.user ? 'Back to Boogle' : 'Sign in'}
                                </Link>
                            </Button>
                        </div>
                    </div>
                </header>

                <div className="mx-auto flex max-w-7xl gap-10 px-6 py-10">
                    <nav className="sticky top-24 hidden h-[calc(100svh-8rem)] w-56 shrink-0 overflow-y-auto lg:block" aria-label="Endpoints">
                        {tags.map((tag) => (
                            <div key={tag.name} className="mb-5">
                                <p className="mb-1.5 text-xs font-medium text-muted-foreground">{tag.name}</p>
                                <ul className="space-y-0.5">
                                    {tag.ops.map((o) => (
                                        <li key={o.id}>
                                            <a href={`#${o.id}`} className="flex items-center gap-2 rounded-md px-2 py-1 text-xs hover:bg-accent">
                                                <span className={cn('w-11 shrink-0 rounded px-1 text-center font-mono text-[10px] font-semibold uppercase', METHOD[o.method])}>{o.method}</span>
                                                <span className="truncate">{o.op.summary?.split(' (')[0]}</span>
                                            </a>
                                        </li>
                                    ))}
                                </ul>
                            </div>
                        ))}
                    </nav>

                    <main className="min-w-0 flex-1">
                        <h1 className="text-3xl font-semibold tracking-tight">{spec.info?.title ?? 'API'}</h1>
                        {spec.info?.description && <p className="mt-3 max-w-3xl text-sm leading-relaxed text-muted-foreground">{inline(spec.info.description)}</p>}
                        <div className="mt-6 grid gap-3 sm:grid-cols-2">
                            <div className="rounded-lg border p-4 text-sm">
                                <p className="font-medium">Base URL</p>
                                <div className="mt-2 flex items-center gap-2">
                                    <code className="flex-1 truncate rounded bg-muted px-2 py-1 font-mono text-xs">{base}</code>
                                    <CopyButton value={base} />
                                </div>
                            </div>
                            <div className="rounded-lg border p-4 text-sm">
                                <p className="flex items-center gap-1.5 font-medium">
                                    <LockIcon className="size-3.5" /> Authentication
                                </p>
                                <p className="mt-2 text-xs text-muted-foreground">
                                    <code className="font-mono">Authorization: Bearer &lt;token&gt;</code> of an administrator, created from Profile → API tokens. Ingestion uses the
                                    project key and token instead.
                                </p>
                            </div>
                        </div>

                        {tags.map((tag) => (
                            <section key={tag.name} className="mt-12">
                                <h2 className="text-xl font-semibold tracking-tight">{tag.name}</h2>
                                {tag.description && <p className="mt-1 text-sm text-muted-foreground">{inline(tag.description)}</p>}
                                <div className="mt-5 space-y-4">
                                    {tag.ops.map((o) => (
                                        <Endpoint key={o.id} {...o} resolve={resolve} />
                                    ))}
                                </div>
                            </section>
                        ))}
                    </main>
                </div>
            </div>
            <Toaster />
        </TooltipProvider>
    );
}

function Endpoint({ id, path, method, op, resolve }: { id: string; path: string; method: string; op: Operation; resolve: (s?: Schema) => Schema | undefined }) {
    const body = op.requestBody?.content?.['application/json'];
    const bodySchema = resolve(body?.schema);

    return (
        <article id={id} className="scroll-mt-20 rounded-xl border">
            <div className="flex flex-wrap items-center gap-3 border-b px-5 py-3">
                <span className={cn('rounded px-1.5 py-0.5 font-mono text-xs font-semibold uppercase', METHOD[method])}>{method}</span>
                <code className="font-mono text-sm">{path}</code>
                <CopyButton value={path} variant="ghost" className="ml-auto" />
            </div>
            <div className="space-y-5 p-5">
                <div>
                    <h3 className="font-medium">{op.summary}</h3>
                    {op.description && <p className="mt-1 text-sm text-muted-foreground">{inline(op.description)}</p>}
                </div>

                {!!op.parameters?.length && (
                    <Fields
                        title="Parameters"
                        rows={op.parameters.map((p) => ({ name: p.name, where: p.in, type: p.schema?.type, required: p.required, description: p.description, enum: p.schema?.enum }))}
                    />
                )}

                {bodySchema?.properties && (
                    <Fields
                        title="Body"
                        rows={Object.entries(bodySchema.properties).map(([name, s]) => {
                            const r = resolve(s);

                            return { name, type: r?.type ?? (s.$ref ? s.$ref.split('/').pop() : undefined), required: bodySchema.required?.includes(name), description: r?.description, enum: r?.enum };
                        })}
                    />
                )}
                {body?.example !== undefined && <Json title="Example request" value={body.example} />}

                <div>
                    <p className="mb-2 text-xs font-medium text-muted-foreground">Responses</p>
                    <div className="divide-y rounded-lg border">
                        {Object.entries(op.responses ?? {}).map(([code, response]) => {
                            const example = response.content?.['application/json']?.example;

                            return (
                                <Collapsible key={code} className="group/resp">
                                    <CollapsibleTrigger
                                        disabled={example === undefined}
                                        className="flex w-full cursor-pointer items-center gap-3 px-4 py-2.5 text-left text-sm hover:bg-muted/40 disabled:cursor-default disabled:hover:bg-transparent"
                                    >
                                        <span
                                            className={cn(
                                                'font-mono text-xs font-semibold',
                                                code.startsWith('2') ? 'text-emerald-600 dark:text-emerald-400' : code.startsWith('4') ? 'text-amber-600 dark:text-amber-400' : 'text-red-600',
                                            )}
                                        >
                                            {code}
                                        </span>
                                        <span className="flex-1 text-xs text-muted-foreground">{response.description ? inline(response.description) : null}</span>
                                        {example !== undefined && <ChevronRightIcon className="size-4 text-muted-foreground transition-transform group-data-[state=open]/resp:rotate-90" />}
                                    </CollapsibleTrigger>
                                    {example !== undefined && (
                                        <CollapsibleContent className="px-4 pb-3">
                                            <Json value={example} />
                                        </CollapsibleContent>
                                    )}
                                </Collapsible>
                            );
                        })}
                    </div>
                </div>
            </div>
        </article>
    );
}

function Fields({ title, rows }: { title: string; rows: { name: string; where?: string; type?: string; required?: boolean; description?: string; enum?: string[] }[] }) {
    return (
        <div>
            <p className="mb-2 text-xs font-medium text-muted-foreground">{title}</p>
            <div className="divide-y rounded-lg border">
                {rows.map((row) => (
                    <div key={row.name} className="grid gap-1 px-4 py-2.5 sm:grid-cols-[12rem_1fr]">
                        <div className="flex flex-wrap items-baseline gap-1.5">
                            <code className="font-mono text-xs font-semibold">{row.name}</code>
                            {row.required && <span className="text-[10px] font-medium text-red-600 uppercase dark:text-red-400">required</span>}
                        </div>
                        <div className="text-xs text-muted-foreground">
                            <span className="font-mono">
                                {row.type ?? 'any'}
                                {row.where && ` · ${row.where}`}
                            </span>
                            {row.enum && <span className="font-mono"> · {row.enum.join(' | ')}</span>}
                            {row.description && <p className="mt-0.5">{inline(row.description)}</p>}
                        </div>
                    </div>
                ))}
            </div>
        </div>
    );
}

function Json({ value, title }: { value: unknown; title?: string }) {
    const text = JSON.stringify(value, null, 2);

    return (
        <div className="overflow-hidden rounded-lg border bg-zinc-950 text-zinc-100 dark:bg-zinc-900">
            {title && (
                <div className="flex items-center justify-between border-b border-white/10 px-3 py-1.5">
                    <span className="font-mono text-[11px] text-zinc-400">{title}</span>
                    <CopyButton value={text} variant="ghost" className="text-zinc-300 hover:bg-white/10 hover:text-white" />
                </div>
            )}
            <pre className="max-h-96 overflow-auto px-4 py-3 font-mono text-[12px] leading-relaxed">{text}</pre>
        </div>
    );
}
