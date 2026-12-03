import { Head } from '@inertiajs/react';

import { AppLogo } from '@/components/app-logo';
import { ExceptionSummary, ExportButtons, KeyValueCard, OutageCard, RequestCard, StackTrace } from '@/components/exception-detail';
import { Toaster } from '@/components/ui/sonner';
import { TooltipProvider } from '@/components/ui/tooltip';
import { shortClass } from '@/lib/utils';
import type { ExceptionDetail } from '@/types';

/** A single exception shared with a read-only link: no panel, no affected user. */
export default function PublicException({ project, exception }: { project: { title: string | null }; exception: ExceptionDetail }) {
    return (
        <TooltipProvider>
            <Head title={`${exception.issue_code ? exception.issue_code + ' · ' : ''}${shortClass(exception.exception)}`} />
            <div className="min-h-svh bg-muted/30">
                <header className="border-b bg-background">
                    <div className="mx-auto flex max-w-5xl flex-wrap items-center gap-3 px-6 py-3">
                        <AppLogo />
                        <span className="text-muted-foreground">/</span>
                        <span className="text-sm text-muted-foreground">
                            Shared exception from <strong className="font-medium text-foreground">{project.title}</strong>
                        </span>
                        <div className="ml-auto flex items-center gap-2">
                            <ExportButtons exception={exception} />
                        </div>
                    </div>
                </header>
                <main className="mx-auto max-w-5xl space-y-6 px-6 py-8">
                    <ExceptionSummary exception={exception} />
                    {exception.is_outage ? <OutageCard exception={exception} /> : <StackTrace exception={exception} />}
                    {exception.http && <RequestCard http={exception.http} />}
                    {exception.storage && <KeyValueCard title="Runtime" values={exception.storage} />}
                    <p className="text-center text-xs text-muted-foreground">
                        Shared read-only with{' '}
                        <a href="https://boogle.web.ap.it" className="underline hover:text-foreground">
                            Boogle
                        </a>
                        , self-hosted exception tracking for Laravel.
                    </p>
                </main>
            </div>
            <Toaster />
        </TooltipProvider>
    );
}
