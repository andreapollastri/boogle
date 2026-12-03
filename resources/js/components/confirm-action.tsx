import { router } from '@inertiajs/react';
import { useState, type ReactNode } from 'react';

import {
    AlertDialog,
    AlertDialogAction,
    AlertDialogCancel,
    AlertDialogContent,
    AlertDialogDescription,
    AlertDialogFooter,
    AlertDialogHeader,
    AlertDialogTitle,
    AlertDialogTrigger,
} from '@/components/ui/alert-dialog';
import { buttonVariants } from '@/components/ui/button';

/**
 * A button that asks before it does something hard to undo, then sends the request.
 */
export function ConfirmAction({
    trigger,
    title,
    description,
    confirm = 'Confirm',
    destructive = false,
    method = 'delete',
    href,
    data,
    onSuccess,
}: {
    trigger: ReactNode;
    title: ReactNode;
    description: ReactNode;
    confirm?: string;
    destructive?: boolean;
    method?: 'delete' | 'post' | 'patch';
    href: string;
    data?: Record<string, string | number | boolean | null | (string | number)[]>;
    onSuccess?: () => void;
}) {
    const [open, setOpen] = useState(false);
    const [busy, setBusy] = useState(false);

    const run = (event: React.MouseEvent) => {
        event.preventDefault();
        router.visit(href, {
            method,
            data,
            preserveScroll: true,
            onStart: () => setBusy(true),
            onFinish: () => {
                setBusy(false);
                setOpen(false);
            },
            onSuccess,
        });
    };

    return (
        <AlertDialog open={open} onOpenChange={setOpen}>
            <AlertDialogTrigger asChild>{trigger}</AlertDialogTrigger>
            <AlertDialogContent>
                <AlertDialogHeader>
                    <AlertDialogTitle>{title}</AlertDialogTitle>
                    <AlertDialogDescription asChild>
                        <div>{description}</div>
                    </AlertDialogDescription>
                </AlertDialogHeader>
                <AlertDialogFooter>
                    <AlertDialogCancel disabled={busy}>Cancel</AlertDialogCancel>
                    <AlertDialogAction onClick={run} disabled={busy} className={destructive ? buttonVariants({ variant: 'destructive' }) : undefined}>
                        {confirm}
                    </AlertDialogAction>
                </AlertDialogFooter>
            </AlertDialogContent>
        </AlertDialog>
    );
}
