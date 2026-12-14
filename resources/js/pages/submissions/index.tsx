import { PageHeader } from '@/components/page-header';
import { PaginationLinks } from '@/components/pagination-links';
import { ParticipantFilters } from '@/components/participant-filters';
import { SubmissionsTable } from '@/components/submissions-table';
import { Card, CardContent } from '@/components/ui/card';
import AppLayout from '@/layouts/app-layout';
import { type BreadcrumbItem, type Paginated, type SubmissionRow } from '@/types';
import { Head } from '@inertiajs/react';

const breadcrumbs: BreadcrumbItem[] = [{ title: 'Natijalar', href: '/submissions' }];

interface Props {
    submissions: Paginated<SubmissionRow>;
    sports: { id: number; name: string }[];
    tasks: { id: number; title: string; sport_id: number }[];
    filters: { sport: number | null; task: number | null; search: string | null };
}

export default function SubmissionsIndex({ submissions, sports, tasks, filters }: Props) {
    return (
        <AppLayout breadcrumbs={breadcrumbs}>
            <Head title="Natijalar" />
            <div className="flex flex-1 flex-col gap-4 p-4">
                <PageHeader title="Natijalar" description="Ishtirokchilar topshiriq bo'yicha yuborgan videolar" />
                <ParticipantFilters url="/submissions" filters={filters} sports={sports} tasks={tasks} />
                <Card className="py-0">
                    <CardContent className="p-0">
                        <SubmissionsTable rows={submissions.data} />
                    </CardContent>
                </Card>
                <PaginationLinks page={submissions} />
            </div>
        </AppLayout>
    );
}
