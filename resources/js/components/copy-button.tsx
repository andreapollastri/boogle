import { CheckIcon, CopyIcon } from 'lucide-react';
import { useState } from 'react';

import { Button } from '@/components/ui/button';
import { copyText, cn } from '@/lib/utils';

export function CopyButton({
    value,
    label,
    className,
    variant = 'outline',
    size,
}: {
    value: string | (() => string);
    label?: string;
    className?: string;
    variant?: 'outline' | 'ghost' | 'secondary';
    size?: 'xs' | 'sm' | 'icon-xs' | 'icon-sm';
}) {
    const [copied, setCopied] = useState(false);

    const copy = async () => {
        await copyText(typeof value === 'function' ? value() : value);
        setCopied(true);
        window.setTimeout(() => setCopied(false), 1600);
    };

    return (
        <Button
            type="button"
            variant={variant}
            size={size ?? (label ? 'xs' : 'icon-xs')}
            onClick={copy}
            className={cn(className)}
            aria-label={label ?? 'Copy'}
            title={label ? undefined : 'Copy'}
        >
            {copied ? <CheckIcon className="text-emerald-600 dark:text-emerald-400" /> : <CopyIcon />}
            {label && <span>{copied ? 'Copied' : label}</span>}
        </Button>
    );
}

/** A value in monospace with a copy button: keys, tokens, URLs. */
export function CopyField({ value, mask = false, className }: { value: string; mask?: boolean; className?: string }) {
    const [revealed, setRevealed] = useState(!mask);

    return (
        <div className={cn('flex min-w-0 items-center gap-1.5', className)}>
            <code className="min-w-0 flex-1 truncate rounded-md border bg-muted/50 px-2.5 py-1.5 font-mono text-xs">
                {revealed ? value : '•'.repeat(Math.min(32, value.length))}
            </code>
            {mask && (
                <Button type="button" variant="outline" size="xs" onClick={() => setRevealed((r) => !r)}>
                    {revealed ? 'Hide' : 'Show'}
                </Button>
            )}
            <CopyButton value={value} />
        </div>
    );
}
