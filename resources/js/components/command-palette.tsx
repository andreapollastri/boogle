import { router, usePage } from '@inertiajs/react';
import {
    ArrowRightIcon,
    BookOpenIcon,
    FolderIcon,
    LayersIcon,
    LayoutDashboardIcon,
    MonitorIcon,
    MoonIcon,
    PlusIcon,
    RefreshCwIcon,
    SearchIcon,
    SunIcon,
    TriangleAlertIcon,
    UserIcon,
    UsersIcon,
} from 'lucide-react';
import { useEffect, useState, type ReactNode } from 'react';
import { route } from 'ziggy-js';

import { HealthDot } from '@/components/status';
import { CommandDialog, CommandEmpty, CommandGroup, CommandInput, CommandItem, CommandList, CommandShortcut } from '@/components/ui/command';
import { useAppearance } from '@/hooks/use-appearance';
import type { SharedData } from '@/types';

type Item = { id: string; title: string; hint?: string | null; icon: ReactNode; run: () => void; trailing?: ReactNode };

export const openPalette = () => window.dispatchEvent(new CustomEvent('boogle:palette'));

/**
 * ⌘K / Ctrl+K: jump to a project or a page, search the exceptions of every project, or type
 * an issue code (#BUG42) to open it.
 */
export function CommandPalette() {
    const { auth, nav } = usePage<SharedData>().props;
    const { setAppearance } = useAppearance();
    const [open, setOpen] = useState(false);
    const [query, setQuery] = useState('');

    useEffect(() => {
        const onOpen = () => setOpen(true);
        window.addEventListener('boogle:palette', onOpen);

        return () => window.removeEventListener('boogle:palette', onOpen);
    }, []);

    useEffect(() => {
        if (!open) setQuery('');
    }, [open]);

    const go = (href: string) => {
        setOpen(false);
        router.visit(href);
    };

    const isAdmin = auth.user?.is_admin ?? false;
    const q = query.trim().toLowerCase();
    const match = (...values: (string | null | undefined)[]) => !q || values.some((v) => v?.toLowerCase().includes(q));

    const projects: Item[] = (nav?.projects ?? [])
                .filter((p) => match(p.title, p.host, p.group))
                .slice(0, 8)
                .map((p) => ({
                    id: `project-${p.id}`,
                    title: p.title,
                    hint: [p.host, p.group].filter(Boolean).join(' · ') || null,
                    icon: <HealthDot health={p.health === 'offline' ? 'offline' : p.open > 0 ? 'warning' : p.health} pulse={false} />,
                    trailing: p.open > 0 ? <span className="text-xs font-medium text-red-600 tabular-nums dark:text-red-400">{p.open} open</span> : null,
                    run: () => go(route('panel.projects.show', p.id)),
                }));

    const exceptionLists: Item[] = q
        ? (nav?.projects ?? [])
              .filter((p) => match(p.title))
              .slice(0, 3)
              .map((p) => ({
                  id: `exceptions-${p.id}`,
                  title: `${p.title} — exceptions`,
                  icon: <TriangleAlertIcon />,
                  trailing: p.open > 0 ? <span className="text-xs text-muted-foreground tabular-nums">{p.open} open</span> : null,
                  run: () => go(route('panel.projects.exceptions.index', p.id)),
              }))
        : [];

    const pages: Item[] = [
        { id: 'dashboard', title: 'Dashboard', hint: 'Every project at a glance', icon: <LayoutDashboardIcon />, run: () => go(route('panel.dashboard')) },
        { id: 'projects', title: 'Projects', hint: 'All projects', icon: <FolderIcon />, run: () => go(route('panel.projects.index')) },
        { id: 'new-project', title: 'New project', hint: 'Start monitoring an app', icon: <PlusIcon />, run: () => go(route('panel.projects.create')) },
        ...(isAdmin
            ? [
                  { id: 'groups', title: 'Groups', hint: 'Teams and issue prefixes', icon: <LayersIcon />, run: () => go(route('panel.groups.index')) },
                  { id: 'users', title: 'Users', hint: 'Who can sign in and what they see', icon: <UsersIcon />, run: () => go(route('panel.users.index')) },
                  { id: 'updates', title: 'Updates', hint: 'Release, channel, nightly update', icon: <RefreshCwIcon />, run: () => go(route('panel.updates.index')) },
              ]
            : []),
        { id: 'profile', title: 'Profile', hint: 'Password, 2FA, notifications, API tokens', icon: <UserIcon />, run: () => go(route('panel.profile')) },
        { id: 'api-docs', title: 'API reference', hint: 'Admin API and ingestion endpoint', icon: <BookOpenIcon />, run: () => go(route('api.docs')) },
    ].filter((p) => match(p.title, p.hint));

    const appearance: Item[] = q
        ? [
              { id: 'light', title: 'Light theme', icon: <SunIcon />, run: () => (setAppearance('light'), setOpen(false)) },
              { id: 'dark', title: 'Dark theme', icon: <MoonIcon />, run: () => (setAppearance('dark'), setOpen(false)) },
              { id: 'system', title: 'System theme', icon: <MonitorIcon />, run: () => (setAppearance('system'), setOpen(false)) },
          ].filter((p) => match(p.title, 'theme appearance'))
        : [];

    const search: Item[] = q
        ? [
              {
                  id: 'search',
                  title: `Search exceptions for “${query.trim()}”`,
                  hint: 'Across every project you can see',
                  icon: <SearchIcon />,
                  run: () => go(route('panel.search', { q: query.trim() })),
              },
          ]
        : [];

    const groups: [string, Item[]][] = [
        ['Projects', projects],
        ['Exceptions', exceptionLists],
        ['Go to', pages],
        ['Appearance', appearance],
        ['Search', search],
    ];

    return (
        <CommandDialog open={open} onOpenChange={setOpen} title="Search Boogle" description="Jump to a project or a page, or search exceptions">
            <CommandInput value={query} onValueChange={setQuery} placeholder="Jump to a project or a page, or search an issue code (#BUG42)…" />
            <CommandList>
                <CommandEmpty>No matches.</CommandEmpty>
                {groups.map(([heading, items]) =>
                    items.length ? (
                        <CommandGroup key={heading} heading={heading}>
                            {items.map((item) => (
                                <CommandItem key={item.id} value={item.id} onSelect={item.run} className="gap-3">
                                    <span className="flex size-4 items-center justify-center">{item.icon}</span>
                                    <span className="min-w-0 flex-1">
                                        <span className="block truncate">{item.title}</span>
                                        {item.hint && <span className="block truncate text-xs text-muted-foreground">{item.hint}</span>}
                                    </span>
                                    {item.trailing}
                                    {item.id === 'search' && (
                                        <CommandShortcut>
                                            <ArrowRightIcon />
                                        </CommandShortcut>
                                    )}
                                </CommandItem>
                            ))}
                        </CommandGroup>
                    ) : null,
                )}
            </CommandList>
            <div className="flex items-center gap-4 border-t bg-muted/40 px-3 py-2 text-[11px] text-muted-foreground">
                <span className="inline-flex items-center gap-1">
                    <kbd className="kbd">↑</kbd>
                    <kbd className="kbd">↓</kbd> move
                </span>
                <span className="inline-flex items-center gap-1">
                    <kbd className="kbd">↵</kbd> open
                </span>
                <span className="ml-auto hidden sm:inline">
                    <kbd className="kbd">/</kbd> focuses the search of a list
                </span>
            </div>
        </CommandDialog>
    );
}
