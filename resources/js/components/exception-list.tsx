import { Link } from '@inertiajs/react';
import { route } from 'ziggy-js';

import { ExceptionName, IssueCode } from '@/components/exception-name';
import { StatusBadge } from '@/components/status';
import { TimeAgo } from '@/components/time';
import type { ExceptionRow } from '@/types';

/** A compact list of exceptions: dashboard, project overview, search. */
export function ExceptionList({ items, showProject = false }: { items: ExceptionRow[]; showProject?: boolean }) {
    return (
        <ul className="divide-y">
            {items.map((e) => (
                <li key={e.id}>
                    <Link
                        href={route('panel.projects.exceptions.show', [e.project_id, e.id])}
                        className="flex items-start gap-4 px-4 py-3 transition-colors hover:bg-muted/50 sm:px-6"
                    >
                        <IssueCode code={e.issue_code} className="mt-0.5 w-20 shrink-0" />
                        <span className="min-w-0 flex-1">
                            <ExceptionName name={e.exception} className="block truncate text-sm" />
                            <span className="mt-0.5 block truncate text-xs text-muted-foreground">{e.error ?? '—'}</span>
                        </span>
                        {showProject && e.project && <span className="hidden w-36 shrink-0 truncate pt-0.5 text-xs text-muted-foreground md:block">{e.project}</span>}
                        <span className="flex shrink-0 flex-col items-end gap-1">
                            <StatusBadge status={e.status} />
                            <TimeAgo value={e.created_at} short className="text-[11px] text-muted-foreground" />
                        </span>
                    </Link>
                </li>
            ))}
        </ul>
    );
}
