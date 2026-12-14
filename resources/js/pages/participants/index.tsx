import { PageHeader } from '@/components/page-header';
import { PaginationLinks } from '@/components/pagination-links';
import { ParticipantFilters } from '@/components/participant-filters';
import { Badge } from '@/components/ui/badge';
import { Card, CardContent } from '@/components/ui/card';
import { Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from '@/components/ui/table';
import AppLayout from '@/layouts/app-layout';
import { formatDateTime, stepLabels } from '@/lib/format';
import { type BreadcrumbItem, type Paginated, type ParticipantCard } from '@/types';
import { Head, Link } from '@inertiajs/react';

const breadcrumbs: BreadcrumbItem[] = [{ title: 'Ishtirokchilar', href: '/participants' }];

interface Props {
    participants: Paginated<ParticipantCard>;
    sports: { id: number; name: string }[];
    filters: { sport: number | null; search: string | null };
}

export default function ParticipantsIndex({ participants, sports, filters }: Props) {
    return (
        <AppLayout breadcrumbs={breadcrumbs}>
            <Head title="Ishtirokchilar" />
            <div className="flex flex-1 flex-col gap-4 p-4">
                <PageHeader title="Ishtirokchilar" description="Botga kirgan barcha foydalanuvchilar" />
                <ParticipantFilters url="/participants" filters={filters} sports={sports} />
                <Card className="py-0">
                    <CardContent className="p-0">
                        <Table>
                            <TableHeader>
                                <TableRow>
                                    <TableHead>Ism</TableHead>
                                    <TableHead>Telefon</TableHead>
                                    <TableHead>O'qish joyi</TableHead>
                                    <TableHead>Sport turi</TableHead>
                                    <TableHead>Holati</TableHead>
                                    <TableHead className="text-right">Videolar</TableHead>
                                    <TableHead>Qo'shilgan</TableHead>
                                </TableRow>
                            </TableHeader>
                            <TableBody>
                                {participants.data.map((p) => (
                                    <TableRow key={p.id}>
                                        <TableCell>
                                            <Link href={`/participants/${p.id}`} className="font-medium hover:underline">
                                                {p.name}
                                            </Link>
                                            {p.username && <div className="text-muted-foreground text-xs">@{p.username}</div>}
                                        </TableCell>
                                        <TableCell className="whitespace-nowrap">{p.phone ?? '—'}</TableCell>
                                        <TableCell className="max-w-48 truncate">{p.study_place ?? '—'}</TableCell>
                                        <TableCell>{p.sport ?? '—'}</TableCell>
                                        <TableCell>
                                            <Badge variant="secondary">{stepLabels[p.step]}</Badge>
                                        </TableCell>
                                        <TableCell className="text-right">{p.submissions_count}</TableCell>
                                        <TableCell className="whitespace-nowrap">{formatDateTime(p.created_at)}</TableCell>
                                    </TableRow>
                                ))}
                                {participants.data.length === 0 && (
                                    <TableRow>
                                        <TableCell colSpan={7} className="text-muted-foreground h-24 text-center">
                                            Ishtirokchilar topilmadi
                                        </TableCell>
                                    </TableRow>
                                )}
                            </TableBody>
                        </Table>
                    </CardContent>
                </Card>
                <PaginationLinks page={participants} />
            </div>
        </AppLayout>
    );
}
