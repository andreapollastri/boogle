import { PlusIcon } from 'lucide-react';
import { useState } from 'react';

import { PageHeader } from '@/components/page-header';
import { SsoSettingsView, type SsoSettingsProps } from '@/components/sso-settings-view';
import { Button } from '@/components/ui/button';
import AppLayout from '@/layouts/app-layout';

const roleNames: Record<string, string> = { admin: 'Administrator', member: 'Member' };

export default function SingleSignOn(props: SsoSettingsProps) {
    const [adding, setAdding] = useState(false);

    return (
        <AppLayout title="Single sign-on" breadcrumbs={[{ title: 'Administration' }, { title: 'Single sign-on' }]}>
            <PageHeader
                title="Single sign-on"
                description="Let people sign in with the account of your organisation — Checkin or any other OpenID Connect provider."
                actions={
                    <Button onClick={() => setAdding(true)}>
                        <PlusIcon />
                        Add a provider
                    </Button>
                }
            />
            <SsoSettingsView {...props} basePath="/settings/sso" roleName={(role) => roleNames[role] ?? role} adding={adding} onAddingChange={setAdding} />
        </AppLayout>
    );
}
