import type { InertiaFormProps } from '@inertiajs/react';

import { Field } from '@/components/field';
import { Input } from '@/components/ui/input';
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '@/components/ui/select';
import { Switch } from '@/components/ui/switch';
import { Textarea } from '@/components/ui/textarea';

export type ProjectFormData = {
    title: string;
    url: string;
    uptime_enabled: boolean;
    uptime_url: string;
    description: string;
    group_id: string;
};

export type GroupOption = { id: string; title: string; prefix: string | null };

const NO_GROUP = '__none';

export function ProjectFields({ form, groups }: { form: InertiaFormProps<ProjectFormData>; groups: GroupOption[] | null }) {
    const { data, setData, errors } = form;

    return (
        <div className="grid gap-6">
            <div className="grid gap-6 sm:grid-cols-2">
                <Field id="title" label="Name" error={errors.title}>
                    <Input id="title" required value={data.title} onChange={(e) => setData('title', e.target.value)} aria-invalid={!!errors.title} placeholder="Storefront" />
                </Field>
                <Field id="url" label="URL" optional error={errors.url} hint="Where the app answers: used for links and the uptime check.">
                    <Input id="url" type="url" value={data.url} onChange={(e) => setData('url', e.target.value)} aria-invalid={!!errors.url} placeholder="https://shop.example.com" />
                </Field>
            </div>

            <div className="rounded-lg border p-4">
                <div className="flex items-start justify-between gap-4">
                    <div>
                        <label htmlFor="uptime_enabled" className="text-sm font-medium">
                            Uptime monitoring
                        </label>
                        <p className="mt-0.5 text-xs text-muted-foreground">
                            One request a minute. An outage opens an <span className="font-mono">#OUT</span> issue and emails the team; the first good answer closes it.
                        </p>
                    </div>
                    <Switch id="uptime_enabled" checked={data.uptime_enabled} onCheckedChange={(v) => setData('uptime_enabled', v)} />
                </div>
                {data.uptime_enabled && (
                    <Field
                        id="uptime_url"
                        label="Health-check URL"
                        optional
                        error={errors.uptime_url}
                        hint="Leave it empty to request the project URL. Laravel answers /up out of the box."
                        className="mt-4"
                    >
                        <Input
                            id="uptime_url"
                            type="url"
                            value={data.uptime_url}
                            onChange={(e) => setData('uptime_url', e.target.value)}
                            aria-invalid={!!errors.uptime_url}
                            placeholder={data.url ? `${data.url.replace(/\/$/, '')}/up` : 'https://shop.example.com/up'}
                        />
                    </Field>
                )}
            </div>

            {groups && (
                <Field id="group_id" label="Group" optional error={errors.group_id} hint="Projects of a group share its issue prefix and numbering, and its members see them.">
                    <Select value={data.group_id || NO_GROUP} onValueChange={(v) => setData('group_id', v === NO_GROUP ? '' : v)}>
                        <SelectTrigger id="group_id" className="w-full">
                            <SelectValue />
                        </SelectTrigger>
                        <SelectContent>
                            <SelectItem value={NO_GROUP}>No group · #BUG…</SelectItem>
                            {groups.map((g) => (
                                <SelectItem key={g.id} value={g.id}>
                                    {g.title} · #{g.prefix ?? 'BUG'}…
                                </SelectItem>
                            ))}
                        </SelectContent>
                    </Select>
                </Field>
            )}

            <Field id="description" label="Description" optional error={errors.description}>
                <Textarea id="description" rows={3} value={data.description} onChange={(e) => setData('description', e.target.value)} />
            </Field>
        </div>
    );
}
