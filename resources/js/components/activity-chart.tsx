import { Bar, BarChart, CartesianGrid, XAxis, YAxis } from 'recharts';

import { ChartContainer, ChartTooltip, ChartTooltipContent, type ChartConfig } from '@/components/ui/chart';
import { formatDay } from '@/lib/format';
import type { DailyActivity } from '@/types';

const config = {
    errors: { label: 'Exceptions', color: 'var(--chart-1)' },
    outages: { label: 'Outages', color: 'var(--chart-2)' },
} satisfies ChartConfig;

/** Exceptions and outages per day. */
export default function ActivityChart({ data, height = 180 }: { data: DailyActivity[]; height?: number }) {
    const rows = data.map((d) => ({ date: d.date, errors: d.total - d.outages, outages: d.outages }));

    return (
        <ChartContainer config={config} className="aspect-auto w-full" style={{ height }}>
            <BarChart data={rows} margin={{ top: 4, right: 0, left: 0, bottom: 0 }} barCategoryGap="22%">
                <CartesianGrid vertical={false} strokeDasharray="3 3" />
                <XAxis
                    dataKey="date"
                    tickLine={false}
                    axisLine={false}
                    tickMargin={8}
                    minTickGap={12}
                    tickFormatter={(d: string) => String(Number(d.slice(8)))}
                />
                <YAxis allowDecimals={false} tickLine={false} axisLine={false} width={28} />
                <ChartTooltip
                    cursor={{ fill: 'var(--muted)', opacity: 0.6 }}
                    content={<ChartTooltipContent labelFormatter={(label) => formatDay(String(label))} />}
                />
                <Bar dataKey="errors" stackId="a" fill="var(--color-errors)" radius={[0, 0, 3, 3]} />
                <Bar dataKey="outages" stackId="a" fill="var(--color-outages)" radius={[3, 3, 0, 0]} />
            </BarChart>
        </ChartContainer>
    );
}
