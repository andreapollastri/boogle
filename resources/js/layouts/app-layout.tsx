import { Head, Link, router } from '@inertiajs/react';
import { ChevronRightIcon, MenuIcon, SearchIcon } from 'lucide-react';
import { Fragment, useEffect, useState, type ReactNode } from 'react';

import { AppLogo } from '@/components/app-logo';
import { AppSidebar } from '@/components/app-sidebar';
import { CommandPalette, openPalette } from '@/components/command-palette';
import { Button } from '@/components/ui/button';
import { Sheet, SheetContent, SheetDescription, SheetTitle } from '@/components/ui/sheet';
import { Toaster } from '@/components/ui/sonner';
import { TooltipProvider } from '@/components/ui/tooltip';
import { useFlash } from '@/hooks/use-flash';
import { useShortcuts } from '@/hooks/use-shortcuts';
import { cn } from '@/lib/utils';

export type Crumb = { title: string; href?: string };

export default function AppLayout({
    title,
    breadcrumbs = [],
    actions,
    children,
    wide = false,
}: {
    title?: string;
    breadcrumbs?: Crumb[];
    actions?: ReactNode;
    children: ReactNode;
    wide?: boolean;
}) {
    const [menu, setMenu] = useState(false);

    useFlash();
    useShortcuts();

    useEffect(() => router.on('navigate', () => setMenu(false)), []);

    return (
        <TooltipProvider>
            <Head title={title} />
            <div className="min-h-svh bg-background lg:flex">
                <aside className="hidden w-64 shrink-0 border-r bg-sidebar lg:block">
                    <div className="sticky top-0 h-svh">
                        <AppSidebar />
                    </div>
                </aside>

                <Sheet open={menu} onOpenChange={setMenu}>
                    <SheetContent side="left" className="w-72 bg-sidebar p-0">
                        <SheetTitle className="sr-only">Navigation</SheetTitle>
                        <SheetDescription className="sr-only">Pages and projects</SheetDescription>
                        <AppSidebar onNavigate={() => setMenu(false)} />
                    </SheetContent>
                </Sheet>

                <div className="flex min-w-0 flex-1 flex-col">
                    <header className="sticky top-0 z-30 flex h-14 shrink-0 items-center gap-3 border-b bg-background/85 px-4 backdrop-blur supports-[backdrop-filter]:bg-background/70 sm:px-6">
                        <Button variant="ghost" size="icon-sm" className="-ml-1.5 lg:hidden" onClick={() => setMenu(true)} aria-label="Open navigation">
                            <MenuIcon />
                        </Button>
                        <Link href="/dashboard" className="lg:hidden">
                            <AppLogo className="[&>span:last-child]:hidden" />
                        </Link>
                        <nav aria-label="Breadcrumb" className="hidden min-w-0 items-center gap-1.5 text-sm text-muted-foreground lg:flex">
                            {breadcrumbs.map((crumb, i) => (
                                <Fragment key={i}>
                                    {i > 0 && <ChevronRightIcon className="size-3.5 shrink-0 opacity-50" />}
                                    {crumb.href && i < breadcrumbs.length - 1 ? (
                                        <Link href={crumb.href} className="truncate hover:text-foreground">
                                            {crumb.title}
                                        </Link>
                                    ) : (
                                        <span className={cn('truncate', i === breadcrumbs.length - 1 && 'font-medium text-foreground')}>{crumb.title}</span>
                                    )}
                                </Fragment>
                            ))}
                        </nav>
                        <div className="ml-auto flex items-center gap-2">
                            {actions}
                            <Button variant="ghost" size="icon-sm" className="lg:hidden" onClick={openPalette} aria-label="Search">
                                <SearchIcon />
                            </Button>
                        </div>
                    </header>

                    <main className={cn('mx-auto w-full flex-1 px-4 py-6 sm:px-6 lg:px-8 lg:py-8', wide ? 'max-w-[96rem]' : 'max-w-7xl')}>{children}</main>
                </div>
            </div>
            <CommandPalette />
            <Toaster position="bottom-right" richColors={false} closeButton />
        </TooltipProvider>
    );
}
