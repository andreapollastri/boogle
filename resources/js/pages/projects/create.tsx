import { Link, useForm } from '@inertiajs/react';
import { LoaderCircleIcon } from 'lucide-react';
import type { FormEvent } from 'react';
import { route } from 'ziggy-js';

import { PageHeader } from '@/components/page-header';
import { ProjectFields, type GroupOption, type ProjectFormData } from '@/components/project-form';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardFooter } from '@/components/ui/card';
import AppLayout from '@/layouts/app-layout';

export default function CreateProject({ groups }: { groups: GroupOption[] | null }) {
    const form = useForm<ProjectFormData>({
        title: '',
        url: '',
        uptime_enabled: true,
        uptime_url: '',
        description: '',
        group_id: '',
    });

    const submit = (event: FormEvent) => {
        event.preventDefault();
        form.post(route('panel.projects.store'));
    };

    return (
        <AppLayout title="New project" breadcrumbs={[{ title: 'Projects', href: route('panel.projects.index') }, { title: 'New project' }]}>
            <div className="mx-auto max-w-2xl">
                <PageHeader title="New project" description="One project per application you want to watch. Next you get the credentials for its client." />
                <form onSubmit={submit}>
                    <Card>
                        <CardContent>
                            <ProjectFields form={form} groups={groups} />
                        </CardContent>
                        <CardFooter className="justify-end gap-2 border-t">
                            <Button variant="ghost" asChild>
                                <Link href={route('panel.projects.index')}>Cancel</Link>
                            </Button>
                            <Button type="submit" disabled={form.processing}>
                                {form.processing && <LoaderCircleIcon className="animate-spin" />}
                                Create project
                            </Button>
                        </CardFooter>
                    </Card>
                </form>
            </div>
        </AppLayout>
    );
}
