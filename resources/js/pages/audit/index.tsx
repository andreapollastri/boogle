import { AuditLogView, type AuditLogProps } from '@/components/audit-log-view';
import { PageHeader } from '@/components/page-header';
import AppLayout from '@/layouts/app-layout';

export default function AuditIndex(props: AuditLogProps) {
    return (
        <AppLayout title="Audit log" breadcrumbs={[{ title: 'Administration' }, { title: 'Audit log' }]}>
            <PageHeader title="Audit log" description="Who signed in, who tried, and who changed what." />
            <AuditLogView {...props} />
        </AppLayout>
    );
}
