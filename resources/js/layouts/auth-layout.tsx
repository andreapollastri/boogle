import { Head, Link, usePage } from '@inertiajs/react';
import type { ReactNode } from 'react';

import { AppLogoIcon } from '@/components/app-logo';
import { Toaster } from '@/components/ui/sonner';
import { useFlash } from '@/hooks/use-flash';
import type { SharedData } from '@/types';

export default function AuthLayout({ title, description, children }: { title: string; description?: ReactNode; children: ReactNode }) {
    const { app } = usePage<SharedData>().props;
    useFlash();

    return (
        <>
            <Head title={title} />
            <div className="relative flex min-h-svh flex-col items-center justify-center bg-muted/40 px-6 py-10">
                <div
                    aria-hidden="true"
                    className="pointer-events-none absolute inset-0 [background-image:radial-gradient(var(--border)_1px,transparent_1px)] [background-size:20px_20px] [mask-image:radial-gradient(ellipse_at_center,black_20%,transparent_70%)] opacity-70"
                />
                <div className="relative w-full max-w-sm">
                    <Link href="/" className="mx-auto mb-6 flex w-fit flex-col items-center gap-3">
                        <AppLogoIcon className="size-11" />
                        <span className="sr-only">Boogle</span>
                    </Link>
                    <div className="rounded-xl border bg-card p-6 shadow-sm sm:p-8">
                        <div className="mb-6 space-y-1.5 text-center">
                            <h1 className="text-xl font-semibold tracking-tight">{title}</h1>
                            {description && <p className="text-sm text-muted-foreground">{description}</p>}
                        </div>
                        {children}
                    </div>
                    <p className="mt-6 text-center text-xs text-muted-foreground">
                        Boogle {app.version} · exceptions and uptime for your Laravel apps
                    </p>
                </div>
            </div>
            <Toaster position="top-center" />
        </>
    );
}
