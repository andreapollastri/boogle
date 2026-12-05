import { Link, router, usePage } from '@inertiajs/react';
import {
    BookOpenIcon,
    ChevronsUpDownIcon,
    FingerprintIcon,
    FolderIcon,
    LayersIcon,
    LayoutDashboardIcon,
    LogOutIcon,
    MonitorIcon,
    MoonIcon,
    PlusIcon,
    RefreshCwIcon,
    ScrollTextIcon,
    SearchIcon,
    SunIcon,
    UserIcon,
    UsersIcon,
} from 'lucide-react';
import type { ReactNode } from 'react';
import { route } from 'ziggy-js';

import { AppLogo } from '@/components/app-logo';
import { openPalette } from '@/components/command-palette';
import { HealthDot } from '@/components/status';
import { Avatar, AvatarFallback } from '@/components/ui/avatar';
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuItem,
    DropdownMenuLabel,
    DropdownMenuRadioGroup,
    DropdownMenuRadioItem,
    DropdownMenuSeparator,
    DropdownMenuSub,
    DropdownMenuSubContent,
    DropdownMenuSubTrigger,
    DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';
import { useAppearance, type Appearance } from '@/hooks/use-appearance';
import { cn, initials } from '@/lib/utils';
import type { SharedData } from '@/types';

function NavItem({ href, icon, active, children, badge }: { href: string; icon: ReactNode; active: boolean; children: ReactNode; badge?: ReactNode }) {
    return (
        <Link
            href={href}
            aria-current={active ? 'page' : undefined}
            className={cn(
                'flex h-8 items-center gap-2.5 rounded-md px-2 text-sm text-sidebar-foreground/75 transition-colors hover:bg-sidebar-accent hover:text-sidebar-accent-foreground [&_svg]:size-4 [&_svg]:shrink-0',
                active && 'bg-sidebar-accent font-medium text-sidebar-accent-foreground',
            )}
        >
            {icon}
            <span className="flex-1 truncate">{children}</span>
            {badge}
        </Link>
    );
}

export function AppSidebar({ onNavigate }: { onNavigate?: () => void }) {
    const page = usePage<SharedData>();
    const { auth, nav, app } = page.props;
    const user = auth.user!;
    const path = page.url.split('?')[0];
    const projects = nav?.projects ?? [];
    const shown = projects.slice(0, 8);
    const currentProject = path.match(/^\/projects\/([0-9a-f-]{36})/)?.[1];
    const { appearance, setAppearance } = useAppearance();

    const is = (prefix: string, exact = false) => (exact ? path === prefix : path === prefix || path.startsWith(prefix + '/'));

    return (
        <div className="flex h-full flex-col" onClick={(e) => (e.target as HTMLElement).closest('a') && onNavigate?.()}>
            <div className="flex h-14 shrink-0 items-center px-4">
                <Link href={route('panel.dashboard')} className="rounded-md outline-none focus-visible:ring-[3px] focus-visible:ring-ring/50">
                    <AppLogo version={app.version} />
                </Link>
            </div>

            <div className="px-3 pb-2">
                <button
                    type="button"
                    onClick={() => {
                        onNavigate?.();
                        openPalette();
                    }}
                    className="flex h-8 w-full cursor-pointer items-center gap-2 rounded-md border bg-background px-2.5 text-sm text-muted-foreground shadow-xs transition-colors hover:bg-accent hover:text-accent-foreground dark:bg-input/30"
                >
                    <SearchIcon className="size-4" />
                    <span className="flex-1 text-left">Search…</span>
                    <kbd className="kbd">⌘K</kbd>
                </button>
            </div>

            <nav className="min-h-0 flex-1 space-y-6 overflow-y-auto overscroll-contain px-3 py-2" aria-label="Main">
                <div className="space-y-0.5">
                    <NavItem href={route('panel.dashboard')} icon={<LayoutDashboardIcon />} active={is('/dashboard')}>
                        Dashboard
                    </NavItem>
                    <NavItem href={route('panel.projects.index')} icon={<FolderIcon />} active={is('/projects', true) || is('/projects/create', true)}>
                        Projects
                    </NavItem>
                    {user.is_admin && (
                        <>
                            <NavItem href={route('panel.groups.index')} icon={<LayersIcon />} active={is('/groups')}>
                                Groups
                            </NavItem>
                            <NavItem href={route('panel.users.index')} icon={<UsersIcon />} active={is('/users')}>
                                Users
                            </NavItem>
                            <NavItem href={route('panel.sso.providers.index')} icon={<FingerprintIcon />} active={is('/settings/sso')}>
                                Single sign-on
                            </NavItem>
                            <NavItem href={route('panel.audit.index')} icon={<ScrollTextIcon />} active={is('/audit-log')}>
                                Audit log
                            </NavItem>
                            <NavItem
                                href={route('panel.updates.index')}
                                icon={<RefreshCwIcon />}
                                active={is('/updates')}
                                badge={nav?.update_available ? <span className="size-1.5 rounded-full bg-brand" title={`${nav.update_available} is available`} /> : null}
                            >
                                Updates
                            </NavItem>
                        </>
                    )}
                </div>

                {projects.length > 0 && (
                    <div>
                        <div className="mb-1 flex items-center justify-between px-2">
                            <p className="text-xs font-medium text-muted-foreground">Projects</p>
                            <Link
                                href={route('panel.projects.create')}
                                className="rounded p-0.5 text-muted-foreground hover:bg-sidebar-accent hover:text-foreground"
                                title="New project"
                                aria-label="New project"
                            >
                                <PlusIcon className="size-3.5" />
                            </Link>
                        </div>
                        <ul className="space-y-0.5">
                            {shown.map((project) => (
                                <li key={project.id}>
                                    <NavItem
                                        href={route('panel.projects.show', project.id)}
                                        active={currentProject === project.id}
                                        icon={
                                            <span className="flex size-4 items-center justify-center">
                                                <HealthDot health={project.health === 'offline' ? 'offline' : project.open > 0 ? 'warning' : project.health} />
                                            </span>
                                        }
                                        badge={
                                            project.open > 0 ? (
                                                <span className="rounded-full bg-status-open/10 px-1.5 text-[10px] leading-4 font-semibold text-red-700 tabular-nums dark:text-red-300">
                                                    {project.open}
                                                </span>
                                            ) : null
                                        }
                                    >
                                        {project.title}
                                    </NavItem>
                                </li>
                            ))}
                        </ul>
                        {projects.length > shown.length && (
                            <Link href={route('panel.projects.index')} className="mt-1 block px-2 py-1 text-xs text-muted-foreground hover:text-foreground">
                                All {projects.length} projects →
                            </Link>
                        )}
                    </div>
                )}
            </nav>

            <div className="shrink-0 border-t p-2 pb-[max(0.5rem,env(safe-area-inset-bottom))]">
                <DropdownMenu>
                    <DropdownMenuTrigger className="flex w-full cursor-pointer items-center gap-2.5 rounded-md p-1.5 text-left outline-none hover:bg-sidebar-accent focus-visible:ring-[3px] focus-visible:ring-ring/50 data-[state=open]:bg-sidebar-accent">
                        <Avatar className="size-8 rounded-md">
                            <AvatarFallback className="rounded-md bg-brand-soft text-brand-foreground">{initials(user.name)}</AvatarFallback>
                        </Avatar>
                        <span className="min-w-0 flex-1 leading-tight">
                            <span className="block truncate text-sm font-medium">{user.name}</span>
                            <span className="block truncate text-xs text-muted-foreground">{user.email}</span>
                        </span>
                        <ChevronsUpDownIcon className="size-4 text-muted-foreground" />
                    </DropdownMenuTrigger>
                    <DropdownMenuContent side="top" align="start" className="w-(--radix-dropdown-menu-trigger-width) min-w-56">
                        <DropdownMenuLabel className="font-normal">
                            <span className="block truncate text-sm font-medium">{user.name}</span>
                            <span className="block truncate text-xs text-muted-foreground">{user.is_admin ? 'Administrator' : 'Member'}</span>
                        </DropdownMenuLabel>
                        <DropdownMenuSeparator />
                        <DropdownMenuItem asChild>
                            <Link href={route('panel.profile')}>
                                <UserIcon />
                                Profile
                            </Link>
                        </DropdownMenuItem>
                        <DropdownMenuItem asChild>
                            <Link href={route('api.docs')}>
                                <BookOpenIcon />
                                API reference
                            </Link>
                        </DropdownMenuItem>
                        <DropdownMenuSub>
                            <DropdownMenuSubTrigger className="[&_svg:not([class*='text-'])]:text-muted-foreground">
                                {appearance === 'dark' ? <MoonIcon className="size-4" /> : appearance === 'light' ? <SunIcon className="size-4" /> : <MonitorIcon className="size-4" />}
                                Appearance
                            </DropdownMenuSubTrigger>
                            <DropdownMenuSubContent>
                                <DropdownMenuRadioGroup value={appearance} onValueChange={(v) => setAppearance(v as Appearance)}>
                                    <DropdownMenuRadioItem value="light">Light</DropdownMenuRadioItem>
                                    <DropdownMenuRadioItem value="dark">Dark</DropdownMenuRadioItem>
                                    <DropdownMenuRadioItem value="system">System</DropdownMenuRadioItem>
                                </DropdownMenuRadioGroup>
                            </DropdownMenuSubContent>
                        </DropdownMenuSub>
                        <DropdownMenuSeparator />
                        <DropdownMenuItem onSelect={() => router.post(route('logout'))}>
                            <LogOutIcon />
                            Sign out
                        </DropdownMenuItem>
                    </DropdownMenuContent>
                </DropdownMenu>
            </div>
        </div>
    );
}
