import { useForm } from '@inertiajs/react';
import { KeyRoundIcon, LoaderCircleIcon, Trash2Icon } from 'lucide-react';
import type { FormEvent } from 'react';
import { route } from 'ziggy-js';

import { ConfirmAction } from '@/components/confirm-action';
import { CopyField } from '@/components/copy-button';
import { ProjectFields, type GroupOption, type ProjectFormData } from '@/components/project-form';
import { ProjectHeader, projectCrumbs } from '@/components/project-header';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardDescription, CardFooter, CardHeader, CardTitle } from '@/components/ui/card';
import AppLayout from '@/layouts/app-layout';
import type { ProjectHeader as Header } from '@/types';

type Project = Header & {
    description: string | null;
    uptime_enabled: boolean;
    uptime_url: string | null;
    group_id: string | null;
    api_token: string;
};

export default function ProjectSettings({ project, groups }: { project: Project; groups: GroupOption[] | null }) {
    const form = useForm<ProjectFormData>({
        title: project.title,
        url: project.url ?? '',
        uptime_enabled: project.uptime_enabled,
        uptime_url: project.uptime_url ?? '',
        description: project.description ?? '',
        group_id: project.group_id ?? '',
    });

    const submit = (event: FormEvent) => {
        event.preventDefault();
        form.patch(route('panel.projects.update', project.id), { preserveScroll: true });
    };

    return (
        <AppLayout title={`Settings — ${project.title}`} breadcrumbs={projectCrumbs(project, 'Settings')}>
            <ProjectHeader project={project} active="settings" />

            <div className="grid grid-cols-1 gap-6 xl:grid-cols-3">
                <form onSubmit={submit} className="xl:col-span-2">
                    <Card>
                        <CardHeader>
                            <CardTitle className="text-sm">General</CardTitle>
                            <CardDescription className="text-xs">Name, address and how Boogle checks that the project is up.</CardDescription>
                        </CardHeader>
                        <CardContent>
                            <ProjectFields form={form} groups={groups} />
                        </CardContent>
                        <CardFooter className="justify-end gap-2 border-t">
                            <Button type="button" variant="ghost" disabled={!form.isDirty || form.processing} onClick={() => form.reset()}>
                                Discard
                            </Button>
                            <Button type="submit" disabled={!form.isDirty || form.processing}>
                                {form.processing && <LoaderCircleIcon className="animate-spin" />}
                                Save changes
                            </Button>
                        </CardFooter>
                    </Card>
                </form>

                <div className="space-y-6">
                    <Card>
                        <CardHeader>
                            <CardTitle className="flex items-center gap-2 text-sm">
                                <KeyRoundIcon className="size-4 text-muted-foreground" />
                                API token
                            </CardTitle>
                            <CardDescription className="text-xs">
                                <span className="font-mono">BOOGLE_KEY</span> of the client. Only this project accepts it.
                            </CardDescription>
                        </CardHeader>
                        <CardContent className="space-y-4">
                            <CopyField value={project.api_token} mask />
                            <ConfirmAction
                                href={route('panel.projects.token', project.id)}
                                method="post"
                                title="Generate a new token?"
                                description="The app keeps sending with the old one and gets refused until you put the new token in its BOOGLE_KEY."
                                confirm="Generate a new token"
                                trigger={
                                    <Button variant="outline" size="sm">
                                        Generate a new token
                                    </Button>
                                }
                            />
                        </CardContent>
                    </Card>

                    <Card className="border-destructive/30">
                        <CardHeader>
                            <CardTitle className="text-sm text-destructive">Delete the project</CardTitle>
                            <CardDescription className="text-xs">Its exceptions, uptime history and team assignments go with it.</CardDescription>
                        </CardHeader>
                        <CardContent>
                            <ConfirmAction
                                href={route('panel.projects.destroy', project.id)}
                                destructive
                                title={`Delete ${project.title}?`}
                                description="This cannot be undone. The client of the app gets refused from now on."
                                confirm="Delete the project"
                                trigger={
                                    <Button variant="destructive" size="sm">
                                        <Trash2Icon />
                                        Delete this project
                                    </Button>
                                }
                            />
                        </CardContent>
                    </Card>
                </div>
            </div>
        </AppLayout>
    );
}
