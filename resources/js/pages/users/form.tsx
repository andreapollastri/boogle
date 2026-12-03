import { Link, useForm } from '@inertiajs/react';
import { LoaderCircleIcon, ShieldOffIcon } from 'lucide-react';
import { useState, type FormEvent } from 'react';
import { route } from 'ziggy-js';

import { ConfirmAction } from '@/components/confirm-action';
import { CopyButton } from '@/components/copy-button';
import { Field } from '@/components/field';
import { PageHeader } from '@/components/page-header';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardDescription, CardFooter, CardHeader, CardTitle } from '@/components/ui/card';
import { Checkbox } from '@/components/ui/checkbox';
import { Input } from '@/components/ui/input';
import { ToggleGroup, ToggleGroupItem } from '@/components/ui/toggle-group';
import AppLayout from '@/layouts/app-layout';

interface Props {
    user: { id: number; name: string; email: string; role: 'admin' | 'basic'; project_ids: string[]; group_ids: string[]; two_factor: boolean } | null;
    proposedPassword: string | null;
    projects: { id: string; title: string; group: string | null }[];
    groups: { id: string; title: string; projects_count: number }[];
}

export default function UserForm({ user, proposedPassword, projects, groups }: Props) {
    const isNew = user === null;
    const form = useForm({
        name: user?.name ?? '',
        email: user?.email ?? '',
        role: user?.role ?? 'basic',
        password: proposedPassword ?? '',
        password_confirmation: proposedPassword ?? '',
        project_ids: user?.project_ids ?? ([] as string[]),
        group_ids: user?.group_ids ?? ([] as string[]),
    });

    const submit = (event: FormEvent) => {
        event.preventDefault();
        if (isNew) form.post(route('panel.users.store'));
        else form.patch(route('panel.users.update', user.id));
    };

    const toggle = (key: 'project_ids' | 'group_ids', id: string, on: boolean) =>
        form.setData(key, on ? [...form.data[key], id] : form.data[key].filter((v) => v !== id));

    const title = isNew ? 'New user' : `Edit ${user.name}`;

    return (
        <AppLayout title={title} breadcrumbs={[{ title: 'Users', href: route('panel.users.index') }, { title: isNew ? 'New user' : user.name }]}>
            <div className="mx-auto max-w-3xl">
                <PageHeader title={title} description={isNew ? 'They sign in with the email and password you choose here.' : undefined} />
                <form onSubmit={submit} className="space-y-6">
                    <Card>
                        <CardHeader>
                            <CardTitle className="text-sm">Account</CardTitle>
                        </CardHeader>
                        <CardContent className="grid gap-6">
                            <div className="grid gap-6 sm:grid-cols-2">
                                <Field id="name" label="Name" error={form.errors.name}>
                                    <Input id="name" required value={form.data.name} onChange={(e) => form.setData('name', e.target.value)} />
                                </Field>
                                <Field id="email" label="Email" error={form.errors.email}>
                                    <Input id="email" type="email" required value={form.data.email} onChange={(e) => form.setData('email', e.target.value)} />
                                </Field>
                            </div>
                            <Field label="Role" error={form.errors.role} hint={form.data.role === 'admin' ? 'Sees and manages everything, users and updates included.' : 'Sees the projects and groups assigned below.'}>
                                <ToggleGroup type="single" value={form.data.role} onValueChange={(v) => v && form.setData('role', v as 'admin' | 'basic')}>
                                    <ToggleGroupItem value="basic">Member</ToggleGroupItem>
                                    <ToggleGroupItem value="admin">Administrator</ToggleGroupItem>
                                </ToggleGroup>
                            </Field>
                            {isNew && (
                                <PasswordField
                                    value={form.data.password}
                                    error={form.errors.password}
                                    onChange={(value) => form.setData((data) => ({ ...data, password: value, password_confirmation: value }))}
                                />
                            )}
                        </CardContent>
                    </Card>

                    {form.data.role === 'basic' && (
                        <Card>
                            <CardHeader>
                                <CardTitle className="text-sm">Access</CardTitle>
                                <CardDescription className="text-xs">A group gives access to every project in it, the ones added later too.</CardDescription>
                            </CardHeader>
                            <CardContent className="grid gap-6 sm:grid-cols-2">
                                <Checklist
                                    title="Groups"
                                    empty="No groups yet."
                                    items={groups.map((g) => ({ id: g.id, label: g.title, hint: `${g.projects_count} ${g.projects_count === 1 ? 'project' : 'projects'}` }))}
                                    selected={form.data.group_ids}
                                    onToggle={(id, on) => toggle('group_ids', id, on)}
                                />
                                <Checklist
                                    title="Projects"
                                    empty="No projects yet."
                                    items={projects.map((p) => ({ id: p.id, label: p.title, hint: p.group }))}
                                    selected={form.data.project_ids}
                                    onToggle={(id, on) => toggle('project_ids', id, on)}
                                />
                            </CardContent>
                        </Card>
                    )}

                    <div className="flex items-center justify-end gap-2">
                        <Button variant="ghost" asChild>
                            <Link href={route('panel.users.index')}>Cancel</Link>
                        </Button>
                        <Button type="submit" disabled={form.processing}>
                            {form.processing && <LoaderCircleIcon className="animate-spin" />}
                            {isNew ? 'Create user' : 'Save changes'}
                        </Button>
                    </div>
                </form>

                {!isNew && user.two_factor && (
                    <Card className="mt-6">
                        <CardHeader>
                            <CardTitle className="text-sm">Two-factor authentication</CardTitle>
                            <CardDescription className="text-xs">On. If they lost their phone and their recovery codes, turn it off so they can sign in and set it up again.</CardDescription>
                        </CardHeader>
                        <CardFooter>
                            <ConfirmAction
                                href={route('panel.users.two-factor.reset', user.id)}
                                destructive
                                title={`Turn off two-factor authentication for ${user.name}?`}
                                description="They sign in with the password alone until they turn it on again from their profile."
                                confirm="Turn it off"
                                trigger={
                                    <Button variant="outline" size="sm">
                                        <ShieldOffIcon />
                                        Turn off two-factor authentication
                                    </Button>
                                }
                            />
                        </CardFooter>
                    </Card>
                )}
            </div>
        </AppLayout>
    );
}

function PasswordField({ value, error, onChange }: { value: string; error?: string; onChange: (value: string) => void }) {
    const [visible, setVisible] = useState(true);

    return (
        <Field
            id="password"
            label="Password"
            error={error}
            hint="A strong one is filled in: copy it and send it to them, or type your own."
            action={
                <div className="flex items-center gap-1">
                    <Button type="button" variant="ghost" size="xs" onClick={() => setVisible((v) => !v)}>
                        {visible ? 'Hide' : 'Show'}
                    </Button>
                    <CopyButton value={value} variant="ghost" />
                </div>
            }
        >
            <Input
                id="password"
                type={visible ? 'text' : 'password'}
                className="font-mono"
                autoComplete="new-password"
                value={value}
                onChange={(e) => onChange(e.target.value)}
            />
        </Field>
    );
}

function Checklist({
    title,
    items,
    selected,
    onToggle,
    empty,
}: {
    title: string;
    items: { id: string; label: string; hint?: string | null }[];
    selected: string[];
    onToggle: (id: string, on: boolean) => void;
    empty: string;
}) {
    return (
        <div>
            <p className="mb-2 text-sm font-medium">
                {title} <span className="font-normal text-muted-foreground tabular-nums">· {selected.length}</span>
            </p>
            {items.length === 0 ? (
                <p className="text-xs text-muted-foreground">{empty}</p>
            ) : (
                <div className="max-h-64 divide-y overflow-auto rounded-md border">
                    {items.map((item) => (
                        <label key={item.id} className="flex cursor-pointer items-center gap-3 px-3 py-2 text-sm hover:bg-muted/50">
                            <Checkbox checked={selected.includes(item.id)} onCheckedChange={(v) => onToggle(item.id, v === true)} />
                            <span className="min-w-0 flex-1 truncate">{item.label}</span>
                            {item.hint && <span className="shrink-0 text-xs text-muted-foreground">{item.hint}</span>}
                        </label>
                    ))}
                </div>
            )}
        </div>
    );
}
