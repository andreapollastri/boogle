import { Link } from '@inertiajs/react';
import { PencilIcon, ShieldCheckIcon, Trash2Icon, UserPlusIcon } from 'lucide-react';
import { route } from 'ziggy-js';

import { ConfirmAction } from '@/components/confirm-action';
import { PageHeader } from '@/components/page-header';
import { Avatar, AvatarFallback } from '@/components/ui/avatar';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card } from '@/components/ui/card';
import { Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from '@/components/ui/table';
import { Tooltip, TooltipContent, TooltipTrigger } from '@/components/ui/tooltip';
import AppLayout from '@/layouts/app-layout';
import { initials } from '@/lib/utils';

interface UserRow {
    id: number;
    name: string;
    email: string;
    is_admin: boolean;
    two_factor: boolean;
    projects_count: number;
    groups_count: number;
    is_me: boolean;
}

export default function Users({ users }: { users: UserRow[] }) {
    return (
        <AppLayout title="Users" breadcrumbs={[{ title: 'Users' }]}>
            <PageHeader
                title="Users"
                description="Administrators see every project. Members see the projects and groups assigned to them."
                actions={
                    <Button asChild>
                        <Link href={route('panel.users.create')}>
                            <UserPlusIcon />
                            New user
                        </Link>
                    </Button>
                }
            />

            <Card className="overflow-hidden py-0">
                <Table>
                    <TableHeader className="bg-muted/40">
                        <TableRow className="hover:bg-transparent">
                            <TableHead className="pl-6">Name</TableHead>
                            <TableHead className="hidden md:table-cell">Access</TableHead>
                            <TableHead>Role</TableHead>
                            <TableHead className="w-px pr-6 text-right">
                                <span className="sr-only">Actions</span>
                            </TableHead>
                        </TableRow>
                    </TableHeader>
                    <TableBody>
                        {users.map((user) => (
                            <TableRow key={user.id}>
                                <TableCell className="py-3 pl-6">
                                    <div className="flex items-center gap-3">
                                        <Avatar className="size-9">
                                            <AvatarFallback className={user.is_admin ? 'bg-brand-soft text-brand-foreground' : undefined}>{initials(user.name)}</AvatarFallback>
                                        </Avatar>
                                        <div className="min-w-0">
                                            <p className="flex items-center gap-1.5 truncate text-sm font-medium">
                                                {user.name}
                                                {user.is_me && <span className="text-xs font-normal text-muted-foreground">(you)</span>}
                                                {user.two_factor && (
                                                    <Tooltip>
                                                        <TooltipTrigger asChild>
                                                            <ShieldCheckIcon className="size-3.5 text-emerald-600 dark:text-emerald-400" />
                                                        </TooltipTrigger>
                                                        <TooltipContent>Two-factor authentication on</TooltipContent>
                                                    </Tooltip>
                                                )}
                                            </p>
                                            <p className="truncate text-xs text-muted-foreground">{user.email}</p>
                                        </div>
                                    </div>
                                </TableCell>
                                <TableCell className="hidden text-xs text-muted-foreground md:table-cell">
                                    {user.is_admin
                                        ? 'Every project and group'
                                        : `${user.projects_count} ${user.projects_count === 1 ? 'project' : 'projects'} · ${user.groups_count} ${user.groups_count === 1 ? 'group' : 'groups'}`}
                                </TableCell>
                                <TableCell>
                                    <Badge variant={user.is_admin ? 'brand' : 'secondary'}>{user.is_admin ? 'Admin' : 'Member'}</Badge>
                                </TableCell>
                                <TableCell className="pr-6">
                                    <div className="flex items-center justify-end gap-1">
                                        <Button variant="ghost" size="icon-xs" asChild>
                                            <Link href={route('panel.users.edit', user.id)} aria-label={`Edit ${user.name}`}>
                                                <PencilIcon />
                                            </Link>
                                        </Button>
                                        {!user.is_me && (
                                            <ConfirmAction
                                                href={route('panel.users.destroy', user.id)}
                                                destructive
                                                title={`Delete ${user.name}?`}
                                                description="The account, its API tokens and its project and group assignments are removed. Their status changes stay in the history, without a name."
                                                confirm="Delete the user"
                                                trigger={
                                                    <Button variant="ghost" size="icon-xs" className="hover:text-destructive" aria-label={`Delete ${user.name}`}>
                                                        <Trash2Icon />
                                                    </Button>
                                                }
                                            />
                                        )}
                                    </div>
                                </TableCell>
                            </TableRow>
                        ))}
                    </TableBody>
                </Table>
            </Card>
        </AppLayout>
    );
}
