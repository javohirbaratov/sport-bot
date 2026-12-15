import { EmptyRow } from '@/components/empty-row';
import { FilterSelect } from '@/components/filter-select';
import { PageHeader } from '@/components/page-header';
import { PaginationLinks } from '@/components/pagination-links';
import { SearchInput } from '@/components/search-input';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent } from '@/components/ui/card';
import { Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from '@/components/ui/table';
import AppLayout from '@/layouts/app-layout';
import { cleanQuery, formatDateTime, formatScore, statusVariant } from '@/lib/format';
import { type BreadcrumbItem, type Paginated, type SubmissionRow } from '@/types';
import { Head, Link, router } from '@inertiajs/react';

interface Filters {
    status: 'pending' | 'scored' | 'returned' | null;
    stage: number | null;
    task: number | null;
    search: string | null;
}

interface Props {
    submissions: Paginated<SubmissionRow>;
    stages: { id: number; number: number; title: string; tasks: { id: number; title: string }[] }[];
    filters: Filters;
    judgesPerSubmission: number;
}

const breadcrumbs: BreadcrumbItem[] = [{ title: 'Videolar va baholar', href: '/submissions' }];

export default function SubmissionsIndex({ submissions, stages, filters, judgesPerSubmission }: Props) {
    const apply = (patch: Partial<Filters>) =>
        router.get('/submissions', cleanQuery({ ...filters, ...patch }), { preserveState: true, preserveScroll: true });
    const tasks = filters.stage ? (stages.find((s) => s.id === filters.stage)?.tasks ?? []) : stages.flatMap((s) => s.tasks);

    return (
        <AppLayout breadcrumbs={breadcrumbs}>
            <Head title="Videolar" />
            <div className="flex flex-1 flex-col gap-4 p-4">
                <PageHeader
                    title="Videolar va baholar"
                    description={`Har bir videoni ${judgesPerSubmission} ta hakam baholaydi, yakuniy ball — ularning o'rtachasi.`}
                />

                <div className="flex flex-wrap items-center gap-2">
                    <SearchInput value={filters.search} onSearch={(search) => apply({ search })} placeholder="Ishtirokchi ID, masalan 10001" />
                    <FilterSelect
                        value={filters.status}
                        onChange={(v) => apply({ status: v as Filters['status'] })}
                        allLabel="Barcha holatlar"
                        options={[
                            { value: 'pending', label: 'Tekshirilmoqda' },
                            { value: 'scored', label: 'Baholangan' },
                            { value: 'returned', label: 'Qaytarilgan' },
                        ]}
                    />
                    <FilterSelect
                        value={filters.stage}
                        onChange={(v) => apply({ stage: v ? Number(v) : null, task: null })}
                        allLabel="Barcha bosqichlar"
                        options={stages.map((s) => ({ value: s.id, label: `${s.number}-bosqich` }))}
                    />
                    <FilterSelect
                        value={filters.task}
                        onChange={(v) => apply({ task: v ? Number(v) : null })}
                        allLabel="Barcha topshiriqlar"
                        options={tasks.map((t) => ({ value: t.id, label: t.title }))}
                        className="w-56"
                    />
                    {(filters.status || filters.stage || filters.task || filters.search) && (
                        <Button variant="ghost" onClick={() => router.get('/submissions')}>
                            Tozalash
                        </Button>
                    )}
                </div>

                <Card>
                    <CardContent className="p-0">
                        <Table>
                            <TableHeader>
                                <TableRow>
                                    <TableHead>Ishtirokchi</TableHead>
                                    <TableHead>Bosqich</TableHead>
                                    <TableHead>Topshiriq</TableHead>
                                    <TableHead>Holati</TableHead>
                                    <TableHead>Baholar</TableHead>
                                    <TableHead className="text-right">Ball</TableHead>
                                    <TableHead>Yuborilgan</TableHead>
                                </TableRow>
                            </TableHeader>
                            <TableBody>
                                {submissions.data.map((s) => (
                                    <TableRow key={s.id} className="cursor-pointer" onClick={() => router.visit(`/submissions/${s.id}`)}>
                                        <TableCell>
                                            <Link href={`/submissions/${s.id}`} className="font-mono font-medium hover:underline">
                                                {s.participant.display_id}
                                            </Link>
                                        </TableCell>
                                        <TableCell>{s.task.stage_number}-bosqich</TableCell>
                                        <TableCell>{s.task.title}</TableCell>
                                        <TableCell>
                                            <Badge variant={statusVariant[s.status]}>{s.status_label}</Badge>
                                        </TableCell>
                                        <TableCell className="text-muted-foreground tabular-nums">
                                            {s.status === 'returned' ? '—' : `${s.scores_count} / ${judgesPerSubmission}`}
                                        </TableCell>
                                        <TableCell className="text-right font-semibold tabular-nums">{formatScore(s.final_score)}</TableCell>
                                        <TableCell className="text-muted-foreground">{formatDateTime(s.created_at)}</TableCell>
                                    </TableRow>
                                ))}
                                {submissions.data.length === 0 && <EmptyRow colSpan={7}>Video topilmadi</EmptyRow>}
                            </TableBody>
                        </Table>
                    </CardContent>
                </Card>

                <PaginationLinks page={submissions} />
            </div>
        </AppLayout>
    );
}
