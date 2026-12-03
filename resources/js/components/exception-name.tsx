import { namespaceOf, shortClass, cn } from '@/lib/utils';

/** The class of an exception: its short name, and the namespace dimmed before it when asked. */
export function ExceptionName({ name, namespace = false, className }: { name?: string | null; namespace?: boolean; className?: string }) {
    const short = shortClass(name);
    const ns = namespace ? namespaceOf(name) : null;

    return (
        <span className={cn('min-w-0 font-medium', className)} title={name ?? undefined}>
            {ns && <span className="font-normal text-muted-foreground">{ns}\</span>}
            {short}
        </span>
    );
}

export function IssueCode({ code, className }: { code?: string | null; className?: string }) {
    return <span className={cn('font-mono text-xs font-medium text-brand-foreground', className)}>{code ?? '—'}</span>;
}
