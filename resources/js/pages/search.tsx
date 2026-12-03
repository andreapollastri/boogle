import { Link, router } from '@inertiajs/react';
import { SearchIcon, SearchXIcon } from 'lucide-react';
import { useState, type FormEvent } from 'react';
import { route } from 'ziggy-js';

import { ExceptionList } from '@/components/exception-list';
import { EmptyState, PageHeader } from '@/components/page-header';
import { Pagination } from '@/components/pagination';
import { HealthBadge } from '@/components/status';
import { Button } from '@/components/ui/button';
import { Card, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import AppLayout from '@/layouts/app-layout';
import { number } from '@/lib/format';
import type { ExceptionRow, Paginated, ProjectCard } from '@/types';

interface Props {
    term: string;
    projects: ProjectCard[];
    exceptions: Paginated<ExceptionRow> | null;
}

export default function Search({ term, projects, exceptions }: Props) {
    const [q, setQ] = useState(term);

    const submit = (event: FormEvent) => {
        event.preventDefault();
        router.get(route('panel.search'), q.trim() ? { q: q.trim() } : {});
    };

    return (
        <AppLayout title={term ? `Search: ${term}` : 'Search'} breadcrumbs={[{ title: 'Search' }]}>
            <PageHeader title="Search" description="Every exception of every project you can open: an issue code, a class, a message, a file, a URL or a host." />

            <form onSubmit={submit} className="mb-6 flex gap-2">
                <div className="relative flex-1">
                    <SearchIcon className="pointer-events-none absolute top-1/2 left-2.5 size-4 -translate-y-1/2 text-muted-foreground" />
                    <Input type="search" autoFocus data-shortcut="search" value={q} onChange={(e) => setQ(e.target.value)} placeholder="#SHOP42, QueryException, checkout…" className="pl-8" />
                </div>
                <Button type="submit">Search</Button>
            </form>

            {term && (
                <div className="space-y-6">
                    {projects.length > 0 && (
                        <Card className="gap-0 overflow-hidden pb-0">
                            <CardHeader className="border-b pb-4">
                                <CardTitle className="text-sm">Projects</CardTitle>
                            </CardHeader>
                            <ul className="divide-y">
                                {projects.map((p) => (
                                    <li key={p.id}>
                                        <Link href={route('panel.projects.show', p.id)} className="flex items-center gap-3 px-6 py-3 hover:bg-muted/50">
                                            <span className="min-w-0 flex-1">
                                                <span className="block truncate text-sm font-medium">{p.title}</span>
                                                <span className="block truncate text-xs text-muted-foreground">{p.host ?? 'No URL'}</span>
                                            </span>
                                            {p.open_count > 0 && <span className="text-xs font-medium text-red-600 tabular-nums dark:text-red-400">{p.open_count} open</span>}
                                            <HealthBadge health={p.health} />
                                        </Link>
                                    </li>
                                ))}
                            </ul>
                        </Card>
                    )}

                    <Card className="gap-0 overflow-hidden py-0">
                        <CardHeader className="border-b py-4">
                            <CardTitle className="text-sm">Exceptions</CardTitle>
                            <CardDescription className="text-xs">
                                {number(exceptions?.total ?? 0)} {exceptions?.total === 1 ? 'match' : 'matches'} for “{term}”
                            </CardDescription>
                        </CardHeader>
                        {exceptions && exceptions.data.length > 0 ? (
                            <>
                                <ExceptionList items={exceptions.data} showProject />
                                <Pagination page={exceptions} noun="exceptions" />
                            </>
                        ) : (
                            <EmptyState icon={<SearchXIcon />} title="No exceptions match" description="Try a shorter term, or an issue code like #BUG42." />
                        )}
                    </Card>
                </div>
            )}
        </AppLayout>
    );
}
