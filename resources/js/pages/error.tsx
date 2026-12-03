import { Head, Link, usePage } from '@inertiajs/react';

import { AppLogoIcon } from '@/components/app-logo';
import { Button } from '@/components/ui/button';
import type { SharedData } from '@/types';

const MESSAGES: Record<number, [string, string]> = {
    403: ['Not for you', 'Your account cannot open this page. An administrator can give you access to the project.'],
    404: ['Not found', 'This page does not exist, or it was deleted.'],
    429: ['Slow down', 'Too many requests in a short time. Wait a minute and try again.'],
    500: ['Something broke', 'Boogle hit an error of its own. It is in the log of the server.'],
    503: ['Back in a moment', 'Boogle is updating or in maintenance. Try again in a minute.'],
};

export default function Error({ status }: { status: number }) {
    const { auth } = usePage<SharedData>().props;
    const [title, description] = MESSAGES[status] ?? ['Error', 'Something went wrong.'];

    return (
        <>
            <Head title={title} />
            <div className="flex min-h-svh flex-col items-center justify-center bg-muted/30 px-6 text-center">
                <AppLogoIcon className="size-12" />
                <p className="mt-6 font-mono text-sm text-muted-foreground">{status}</p>
                <h1 className="mt-1 text-2xl font-semibold tracking-tight">{title}</h1>
                <p className="mt-2 max-w-sm text-sm text-muted-foreground">{description}</p>
                <div className="mt-6 flex gap-2">
                    <Button variant="outline" onClick={() => window.history.back()}>
                        Go back
                    </Button>
                    <Button asChild>
                        <Link href={auth?.user ? '/dashboard' : '/login'}>{auth?.user ? 'Dashboard' : 'Sign in'}</Link>
                    </Button>
                </div>
            </div>
        </>
    );
}
