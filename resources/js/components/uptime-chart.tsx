import { Bar, BarChart, CartesianGrid, Cell, XAxis, YAxis } from 'recharts';

import { ChartContainer, ChartTooltip, type ChartConfig } from '@/components/ui/chart';
import { formatTime } from '@/lib/format';

export type Bucket = { at: string; checks: number; failed: number; avg_ms: number | null };

const config = { ms: { label: 'Response', color: 'var(--chart-1)' } } satisfies ChartConfig;

/** Response time over the last 3 hours, in 5-minute buckets. */
export default function UptimeChart({ buckets }: { buckets: Bucket[] }) {
    const max = Math.max(1, ...buckets.map((b) => b.avg_ms ?? 0));
    const rows = buckets.map((b) => ({
        ...b,
        // Buckets where every check failed get a full red bar; empty ones a stub.
        value: b.checks === 0 ? max * 0.02 : b.avg_ms === null ? max : b.avg_ms,
    }));

    return (
        <ChartContainer config={config} className="aspect-auto h-[120px] w-full">
            <BarChart data={rows} margin={{ top: 4, right: 0, left: 0, bottom: 0 }} barCategoryGap="12%">
                <CartesianGrid vertical={false} strokeDasharray="3 3" />
                <XAxis dataKey="at" tickLine={false} axisLine={false} tickMargin={6} interval={5} tickFormatter={(v: string) => formatTime(v)} />
                <YAxis tickLine={false} axisLine={false} width={52} tickCount={3} tickFormatter={(v: number) => `${Math.round(v)}ms`} />
                <ChartTooltip
                    cursor={{ fill: 'var(--muted)', opacity: 0.6 }}
                    content={({ active, payload }) => {
                        const b = active && payload?.[0]?.payload ? (payload[0].payload as Bucket) : null;
                        if (!b) return null;

                        return (
                            <div className="grid gap-1 rounded-lg border bg-background px-2.5 py-1.5 text-xs shadow-xl">
                                <span className="font-medium">{formatTime(b.at)}</span>
                                {b.checks === 0 ? (
                                    <span className="text-muted-foreground">No checks</span>
                                ) : (
                                    <>
                                        <span className="text-muted-foreground">
                                            {b.checks} {b.checks === 1 ? 'check' : 'checks'}
                                            {b.failed > 0 && <span className="text-red-600 dark:text-red-400"> · {b.failed} failed</span>}
                                        </span>
                                        {b.avg_ms !== null && <span className="font-mono tabular-nums">{b.avg_ms} ms</span>}
                                    </>
                                )}
                            </div>
                        );
                    }}
                />
                <Bar dataKey="value" radius={[2, 2, 0, 0]}>
                    {rows.map((b) => (
                        <Cell
                            key={b.at}
                            fill={b.checks === 0 ? 'var(--muted)' : b.avg_ms === null ? 'var(--status-open)' : b.failed > 0 ? 'var(--status-read)' : 'var(--chart-1)'}
                        />
                    ))}
                </Bar>
            </BarChart>
        </ChartContainer>
    );
}
