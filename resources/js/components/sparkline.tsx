import { cn } from '@/lib/utils';

/** A tiny bar chart of daily counts, oldest first. */
export function Sparkline({ values, className, height = 28 }: { values: number[]; className?: string; height?: number }) {
    const max = Math.max(1, ...values);
    const width = values.length * 6;

    return (
        <svg viewBox={`0 0 ${width} ${height}`} preserveAspectRatio="none" className={cn('w-full', className)} style={{ height }} aria-hidden="true">
            {values.map((value, i) => {
                const h = value ? Math.max(3, Math.round((value / max) * (height - 2))) : 2;

                return (
                    <rect
                        key={i}
                        x={i * 6 + 0.5}
                        y={height - h}
                        width={5}
                        height={h}
                        rx={1}
                        className={value ? 'fill-brand/75' : 'fill-muted-foreground/15'}
                    />
                );
            })}
        </svg>
    );
}
