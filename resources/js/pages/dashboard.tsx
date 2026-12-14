import { PageHeader } from '@/components/page-header';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';
import { Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from '@/components/ui/table';
import AppLayout from '@/layouts/app-layout';
import { formatDateTime } from '@/lib/format';
import { type BreadcrumbItem, type SubmissionRow } from '@/types';
import { Head, Link } from '@inertiajs/react';
import { ClipboardList, UserPlus, Users, Video } from 'lucide-react';

interface Props {
    stats: {
        participants: number;
        unfinished_registrations: number;
        submissions: number;
        submissions_today: number;
        active_tasks: number;
    };
    sports: { id: number; name: string; is_active: boolean; participants_count: number; tasks_count: number; submissions_count: number }[];
    latest: SubmissionRow[];
}

const breadcrumbs: BreadcrumbItem[] = [{ title: 'Bosh sahifa', href: '/dashboard' }];

export default function Dashboard({ stats, sports, latest }: Props) {
    const cards = [
        { label: 'Ishtirokchilar', value: stats.participants, hint: "Ro'yxatdan to'liq o'tganlar", icon: Users },
        { label: "Ro'yxatdan o'tmoqda", value: stats.unfinished_registrations, hint: 'Hali yakunlamaganlar', icon: UserPlus },
        { label: 'Videolar', value: stats.submissions, hint: `Bugun: ${stats.submissions_today}`, icon: Video },
        { label: 'Faol topshiriqlar', value: stats.active_tasks, hint: "Barcha sport turlari bo'yicha", icon: ClipboardList },
    ];

    return (
        <AppLayout breadcrumbs={breadcrumbs}>
            <Head title="Bosh sahifa" />
            <div className="flex flex-1 flex-col gap-4 p-4">
                <PageHeader title="Bosh sahifa" description="Bot faoliyati bo'yicha umumiy ko'rsatkichlar" />

                <div className="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
                    {cards.map((c) => (
                        <Card key={c.label}>
                            <CardHeader className="flex flex-row items-center justify-between space-y-0 pb-2">
                                <CardDescription>{c.label}</CardDescription>
                                <c.icon className="text-muted-foreground size-4" />
                            </CardHeader>
                            <CardContent>
                                <div className="text-2xl font-bold">{c.value}</div>
                                <p className="text-muted-foreground text-xs">{c.hint}</p>
                            </CardContent>
                        </Card>
                    ))}
                </div>

                <div className="grid gap-4 xl:grid-cols-5">
                    <Card className="xl:col-span-2">
                        <CardHeader>
                            <CardTitle>Sport turlari bo'yicha</CardTitle>
                        </CardHeader>
                        <CardContent>
                            <Table>
                                <TableHeader>
                                    <TableRow>
                                        <TableHead>Sport turi</TableHead>
                                        <TableHead className="text-right">Ishtirokchi</TableHead>
                                        <TableHead className="text-right">Topshiriq</TableHead>
                                        <TableHead className="text-right">Video</TableHead>
                                    </TableRow>
                                </TableHeader>
                                <TableBody>
                                    {sports.map((s) => (
                                        <TableRow key={s.id}>
                                            <TableCell>
                                                <Link href={`/submissions?sport=${s.id}`} className="hover:underline">
                                                    {s.name}
                                                </Link>
                                                {!s.is_active && (
                                                    <Badge variant="secondary" className="ml-2">
                                                        nofaol
                                                    </Badge>
                                                )}
                                            </TableCell>
                                            <TableCell className="text-right">{s.participants_count}</TableCell>
                                            <TableCell className="text-right">{s.tasks_count}</TableCell>
                                            <TableCell className="text-right">{s.submissions_count}</TableCell>
                                        </TableRow>
                                    ))}
                                    {sports.length === 0 && (
                                        <TableRow>
                                            <TableCell colSpan={4} className="text-muted-foreground text-center">
                                                Sport turlari hali qo'shilmagan
                                            </TableCell>
                                        </TableRow>
                                    )}
                                </TableBody>
                            </Table>
                        </CardContent>
                    </Card>

                    <Card className="xl:col-span-3">
                        <CardHeader className="flex flex-row items-center justify-between space-y-0">
                            <CardTitle>So'nggi videolar</CardTitle>
                            <Button asChild variant="outline" size="sm">
                                <Link href="/submissions">Barchasi</Link>
                            </Button>
                        </CardHeader>
                        <CardContent>
                            <Table>
                                <TableHeader>
                                    <TableRow>
                                        <TableHead>Ishtirokchi</TableHead>
                                        <TableHead>Topshiriq</TableHead>
                                        <TableHead className="text-right">Vaqti</TableHead>
                                    </TableRow>
                                </TableHeader>
                                <TableBody>
                                    {latest.map((s) => (
                                        <TableRow key={s.id}>
                                            <TableCell>
                                                <Link href={`/submissions/${s.id}`} className="font-medium hover:underline">
                                                    {s.participant.name}
                                                </Link>
                                                <div className="text-muted-foreground text-xs">{s.participant.study_place}</div>
                                            </TableCell>
                                            <TableCell>
                                                {s.task.title}
                                                <div className="text-muted-foreground text-xs">{s.task.sport}</div>
                                            </TableCell>
                                            <TableCell className="text-right whitespace-nowrap">{formatDateTime(s.created_at)}</TableCell>
                                        </TableRow>
                                    ))}
                                    {latest.length === 0 && (
                                        <TableRow>
                                            <TableCell colSpan={3} className="text-muted-foreground text-center">
                                                Hali video yuborilmagan
                                            </TableCell>
                                        </TableRow>
                                    )}
                                </TableBody>
                            </Table>
                        </CardContent>
                    </Card>
                </div>
            </div>
        </AppLayout>
    );
}
