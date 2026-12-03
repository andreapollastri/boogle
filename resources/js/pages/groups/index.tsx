import { Link, useForm } from '@inertiajs/react';
import { LayersIcon, LoaderCircleIcon, PencilIcon, PlusIcon, Trash2Icon } from 'lucide-react';
import { useState, type FormEvent } from 'react';
import { route } from 'ziggy-js';

import { ConfirmAction } from '@/components/confirm-action';
import { Field } from '@/components/field';
import { EmptyState, PageHeader } from '@/components/page-header';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card } from '@/components/ui/card';
import { Dialog, DialogContent, DialogDescription, DialogFooter, DialogHeader, DialogTitle } from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Textarea } from '@/components/ui/textarea';
import AppLayout from '@/layouts/app-layout';

interface Group {
    id: string;
    title: string;
    description: string | null;
    issue_prefix: string | null;
    projects: { id: string; title: string }[];
    members: { id: number; name: string }[];
    projects_count: number;
    members_count: number;
}

export default function Groups({ groups }: { groups: Group[] }) {
    const [editing, setEditing] = useState<Group | null | 'new'>(null);

    return (
        <AppLayout title="Groups" breadcrumbs={[{ title: 'Groups' }]}>
            <PageHeader
                title="Groups"
                description="Group related projects, give a team access to all of them, and number their issues with a prefix of their own."
                actions={
                    <Button onClick={() => setEditing('new')}>
                        <PlusIcon />
                        New group
                    </Button>
                }
            />

            {groups.length === 0 ? (
                <Card>
                    <EmptyState
                        icon={<LayersIcon />}
                        title="No groups yet"
                        description="A group shares its projects with its members and gives their issues a prefix, like #SHOP12."
                        action={<Button onClick={() => setEditing('new')}>Create the first group</Button>}
                    />
                </Card>
            ) : (
                <div className="grid grid-cols-1 gap-4 md:grid-cols-2 2xl:grid-cols-3">
                    {groups.map((group) => (
                        <Card key={group.id} className="group relative gap-0 py-0 transition-colors hover:border-foreground/20">
                            <div className="flex-1 p-5">
                                <div className="flex items-start justify-between gap-3">
                                    <div className="min-w-0">
                                        <h3 className="text-sm font-semibold">
                                            <Link href={route('panel.projects.index', { group_id: group.id })} className="after:absolute after:inset-0 after:rounded-xl">
                                                {group.title}
                                            </Link>
                                        </h3>
                                        {group.description && <p className="mt-1 text-xs text-muted-foreground">{group.description}</p>}
                                    </div>
                                    <Badge variant="brand" className="font-mono" title="Issue code prefix">
                                        #{group.issue_prefix ?? 'BUG'}
                                    </Badge>
                                </div>
                                <div className="mt-4 flex flex-wrap gap-1.5">
                                    {group.projects.length === 0 ? (
                                        <span className="text-xs text-muted-foreground">No projects yet</span>
                                    ) : (
                                        group.projects.map((p) => (
                                            <Badge key={p.id} variant="secondary" className="font-normal">
                                                {p.title}
                                            </Badge>
                                        ))
                                    )}
                                </div>
                            </div>
                            <div className="relative z-10 flex items-center gap-3 border-t px-5 py-2.5 text-xs text-muted-foreground">
                                <span className="min-w-0 truncate">
                                    {group.projects_count} {group.projects_count === 1 ? 'project' : 'projects'} · {group.members_count}{' '}
                                    {group.members_count === 1 ? 'member' : 'members'}
                                    {group.members.length > 0 && <span className="hidden sm:inline"> ({group.members.map((m) => m.name.split(' ')[0]).join(', ')})</span>}
                                </span>
                                <div className="ml-auto flex items-center gap-1">
                                    <Button variant="ghost" size="icon-xs" onClick={() => setEditing(group)} aria-label={`Edit ${group.title}`}>
                                        <PencilIcon />
                                    </Button>
                                    <ConfirmAction
                                        href={route('panel.groups.destroy', group.id)}
                                        destructive
                                        title={`Delete the group ${group.title}?`}
                                        description="Its projects stay, without a group: new issues get #BUG codes and its members no longer see them through it."
                                        confirm="Delete the group"
                                        trigger={
                                            <Button variant="ghost" size="icon-xs" className="hover:text-destructive" aria-label={`Delete ${group.title}`}>
                                                <Trash2Icon />
                                            </Button>
                                        }
                                    />
                                </div>
                            </div>
                        </Card>
                    ))}
                </div>
            )}

            <p className="mt-6 text-xs text-muted-foreground">
                Members are assigned to groups from{' '}
                <Link href={route('panel.users.index')} className="font-medium text-foreground hover:underline">
                    Users
                </Link>
                .
            </p>

            <GroupDialog group={editing} onClose={() => setEditing(null)} />
        </AppLayout>
    );
}

function GroupDialog({ group, onClose }: { group: Group | null | 'new'; onClose: () => void }) {
    const isNew = group === 'new';
    const current = group && group !== 'new' ? group : null;

    return (
        <Dialog open={group !== null} onOpenChange={(open) => !open && onClose()}>
            <DialogContent>
                {group !== null && <GroupForm key={current?.id ?? 'new'} group={current} isNew={isNew} onDone={onClose} />}
            </DialogContent>
        </Dialog>
    );
}

function GroupForm({ group, isNew, onDone }: { group: Group | null; isNew: boolean; onDone: () => void }) {
    const form = useForm({
        title: group?.title ?? '',
        description: group?.description ?? '',
        issue_prefix: group?.issue_prefix ?? '',
    });

    const submit = (event: FormEvent) => {
        event.preventDefault();
        const options = { preserveScroll: true, onSuccess: onDone };
        if (isNew) form.post(route('panel.groups.store'), options);
        else form.patch(route('panel.groups.update', group!.id), options);
    };

    return (
        <form onSubmit={submit} className="grid gap-5">
            <DialogHeader>
                <DialogTitle>{isNew ? 'New group' : `Edit ${group?.title}`}</DialogTitle>
                <DialogDescription>Projects of a group share its issue numbering and its members.</DialogDescription>
            </DialogHeader>
            <Field id="title" label="Name" error={form.errors.title}>
                <Input id="title" autoFocus required value={form.data.title} onChange={(e) => form.setData('title', e.target.value)} placeholder="E-commerce" />
            </Field>
            <Field id="description" label="Description" optional error={form.errors.description}>
                <Textarea id="description" rows={2} value={form.data.description} onChange={(e) => form.setData('description', e.target.value)} />
            </Field>
            <Field
                id="issue_prefix"
                label="Issue prefix"
                optional
                error={form.errors.issue_prefix}
                hint={
                    <>
                        Letters and numbers, up to 8: <span className="font-mono">SHOP</span> gives <span className="font-mono">#SHOP1</span>. Empty means{' '}
                        <span className="font-mono">#BUG</span>; <span className="font-mono">OUT</span> is for outages.
                    </>
                }
            >
                <Input
                    id="issue_prefix"
                    maxLength={8}
                    className="font-mono uppercase"
                    value={form.data.issue_prefix}
                    onChange={(e) => form.setData('issue_prefix', e.target.value.toUpperCase().replace(/[^A-Z0-9]/g, ''))}
                    placeholder="SHOP"
                />
            </Field>
            <DialogFooter>
                <Button type="button" variant="outline" onClick={onDone}>
                    Cancel
                </Button>
                <Button type="submit" disabled={form.processing}>
                    {form.processing && <LoaderCircleIcon className="animate-spin" />}
                    {isNew ? 'Create group' : 'Save'}
                </Button>
            </DialogFooter>
        </form>
    );
}
