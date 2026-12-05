import { Head, Link, usePage } from '@inertiajs/react';
import type { ReactNode } from 'react';

import { AppLogoIcon } from '@/components/app-logo';
import { DoorArt } from '@/components/door/door-art';
import { Toaster } from '@/components/ui/sonner';
import { useFlash } from '@/hooks/use-flash';
import type { SharedData } from '@/types';

/**
 * The door: the form on one side, an abstract composition in Boogle's colours on the other (from 1024px) — the
 * sign-in of every product of the family looks like this.
 */
export default function AuthLayout({ title, description, children }: { title: string; description?: ReactNode; children: ReactNode }) {
    const { app } = usePage<SharedData>().props;
    useFlash();

    return (
        <>
            <Head title={title} />
            <div className="grid min-h-svh lg:grid-cols-[minmax(0,1fr)_minmax(0,1.05fr)]">
                <div className="flex min-w-0 flex-col gap-4 p-6 md:p-10">
                    <header className="flex items-center justify-between gap-3">
                        <Link href="/" className="inline-flex items-center gap-2 font-semibold tracking-tight">
                            <AppLogoIcon className="size-7" />
                            Boogle
                        </Link>
                    </header>
                    <main className="flex flex-1 items-center justify-center">
                        <div className="w-full max-w-sm">
                            <div className="mb-6 space-y-2 text-center">
                                <h1 className="text-2xl font-bold tracking-tight text-balance">{title}</h1>
                                {description && <p className="text-sm text-pretty text-muted-foreground">{description}</p>}
                            </div>
                            {children}
                        </div>
                    </main>
                    <footer className="text-center text-xs text-muted-foreground">Boogle {app.version} · exceptions and uptime for your Laravel apps</footer>
                </div>
                <DoorArt />
            </div>
            <Toaster position="top-center" />
        </>
    );
}
