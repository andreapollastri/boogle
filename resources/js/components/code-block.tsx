import { CopyButton } from '@/components/copy-button';
import { cn } from '@/lib/utils';

/** A block of code to copy: commands, .env lines, snippets. */
export function CodeBlock({ code, title, className }: { code: string; title?: string; className?: string }) {
    return (
        <div className={cn('overflow-hidden rounded-lg border bg-zinc-950 text-zinc-100 dark:bg-zinc-900', className)}>
            <div className="flex items-center justify-between gap-2 border-b border-white/10 px-3 py-1.5">
                <span className="font-mono text-[11px] text-zinc-400">{title ?? 'Terminal'}</span>
                <CopyButton value={code} variant="ghost" className="text-zinc-300 hover:bg-white/10 hover:text-white" />
            </div>
            <pre className="overflow-x-auto px-4 py-3 font-mono text-[12.5px] leading-relaxed">
                <code>{code}</code>
            </pre>
        </div>
    );
}
