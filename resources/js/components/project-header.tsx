import { Link } from '@inertiajs/react';
import { ExternalLinkIcon } from 'lucide-react';
import type { ReactNode } from 'react';
import { route } from 'ziggy-js';

import { HealthBadge } from '@/components/status';
import { cn } from '@/lib/utils';
import type { ProjectHeader as Project } from '@/types';

export type ProjectTab = 'overview' | 'exceptions' | 'mcp' | 'installation' | 'settings';

export function projectCrumbs(project: Project, last?: string) {
    return [
        { title: 'Projects', href: route('panel.projects.index') },
        ...(project.group ? [{ title: project.group.title, href: route('panel.projects.index', { group_id: project.group.id }) }] : []),
        { title: project.title, href: route('panel.projects.show', project.id) },
        ...(last ? [{ title: last }] : []),
    ];
}

export function ProjectHeader({ project, active, actions }: { project: Project; active: ProjectTab; actions?: ReactNode }) {
    const tabs: [ProjectTab, string, string, number | null][] = [
        ['overview', 'Overview', route('panel.projects.show', project.id), null],
        ['exceptions', 'Exceptions', route('panel.projects.exceptions.index', project.id), project.open || null],
        ...(project.mcp ? ([['mcp', 'MCP', route('panel.projects.mcp', project.id), null]] as [ProjectTab, string, string, null][]) : []),
        ...(project.can_manage
            ? ([
                  ['installation', 'Installation', route('panel.projects.installation', project.id), null],
                  ['settings', 'Settings', route('panel.projects.edit', project.id), null],
              ] as [ProjectTab, string, string, null][])
            : []),
    ];

    return (
        <div className="mb-6">
            <div className="flex flex-wrap items-center justify-between gap-4">
                <div className="flex min-w-0 items-center gap-3.5">
                    <div className="flex size-11 shrink-0 items-center justify-center rounded-lg border bg-muted text-base font-semibold">
                        {project.title.charAt(0).toUpperCase()}
                    </div>
                    <div className="min-w-0">
                        <h1 className="truncate text-xl font-semibold tracking-tight">{project.title}</h1>
                        <div className="mt-0.5 flex flex-wrap items-center gap-x-3 gap-y-1 text-sm text-muted-foreground">
                            {project.url && (
                                <a href={project.url} target="_blank" rel="noopener noreferrer" className="inline-flex items-center gap-1 hover:text-foreground">
                                    {project.host}
                                    <ExternalLinkIcon className="size-3" />
                                </a>
                            )}
                            <HealthBadge health={project.health} />
                        </div>
                    </div>
                </div>
                {actions && <div className="flex flex-wrap items-center gap-2">{actions}</div>}
            </div>

            <nav className="mt-5 flex gap-1 overflow-x-auto border-b" aria-label="Project sections">
                {tabs.map(([key, label, href, badge]) => (
                    <Link
                        key={key}
                        href={href}
                        aria-current={active === key ? 'page' : undefined}
                        className={cn(
                            '-mb-px inline-flex items-center gap-2 border-b-2 px-3 py-2.5 text-sm font-medium whitespace-nowrap transition-colors',
                            active === key ? 'border-foreground text-foreground' : 'border-transparent text-muted-foreground hover:text-foreground',
                        )}
                    >
                        {label}
                        {badge ? (
                            <span className="rounded-full bg-status-open/10 px-1.5 py-0.5 text-[10px] leading-none font-semibold text-red-700 tabular-nums dark:text-red-300">
                                {badge}
                            </span>
                        ) : null}
                    </Link>
                ))}
            </nav>
        </div>
    );
}
