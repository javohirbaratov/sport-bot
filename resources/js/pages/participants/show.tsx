import { PageHeader } from '@/components/page-header';
import { ParticipantInfo } from '@/components/participant-info';
import { SubmissionsTable } from '@/components/submissions-table';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import AppLayout from '@/layouts/app-layout';
import { type BreadcrumbItem, type ParticipantCard, type SubmissionRow } from '@/types';
import { Head } from '@inertiajs/react';

export default function ParticipantShow({ participant, submissions }: { participant: ParticipantCard; submissions: SubmissionRow[] }) {
    const breadcrumbs: BreadcrumbItem[] = [
        { title: 'Ishtirokchilar', href: '/participants' },
        { title: participant.name, href: `/participants/${participant.id}` },
    ];

    return (
        <AppLayout breadcrumbs={breadcrumbs}>
            <Head title={participant.name} />
            <div className="flex flex-1 flex-col gap-4 p-4">
                <PageHeader title={participant.name} description={`${submissions.length} ta video yuborgan`} />
                <div className="grid gap-4 lg:grid-cols-3">
                    <Card className="content-start">
                        <CardHeader>
                            <CardTitle>Ma'lumotlar</CardTitle>
                        </CardHeader>
                        <CardContent>
                            <ParticipantInfo participant={participant} />
                        </CardContent>
                    </Card>
                    <Card className="py-0 lg:col-span-2">
                        <CardContent className="p-0">
                            <SubmissionsTable rows={submissions} showParticipant={false} />
                        </CardContent>
                    </Card>
                </div>
            </div>
        </AppLayout>
    );
}
