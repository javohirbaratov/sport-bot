import { PageHeader } from '@/components/page-header';
import { PersonalHidden } from '@/components/personal-hidden';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';
import { Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from '@/components/ui/table';
import AppLayout from '@/layouts/app-layout';
import { formatScore } from '@/lib/format';
import { type BreadcrumbItem, type ParticipantRow, type SharedData } from '@/types';
import { Head, Link, usePage } from '@inertiajs/react';
import { Clock, MessageSquareWarning, UserPlus, Users, Video } from 'lucide-react';

interface Props {
    stats: {
        participants: number;
        registering: number;
        registered_today: number;
        videos: number;
        pending: number;
        scored: number;
        appeals_new: number;
        appeals_overdue: number;
    };
    byRegion: { id: number; name: string; type: 'city' | 'district'; participants: number; avg_score: number }[];
    byGrade: { grade: number; participants: number }[];
    top: ParticipantRow[];
}

const breadcrumbs: BreadcrumbItem[] = [{ title: 'Bosh sahifa', href: '/dashboard' }];

export default function Dashboard({ stats, byRegion, byGrade, top }: Props) {
    const { auth } = usePage<SharedData>().props;
    const maxRegion = Math.max(1, ...byRegion.map((r) => r.participants));
    const maxGrade = Math.max(1, ...byGrade.map((g) => g.participants));

    const cards = [
        { label: 'Ishtirokchilar', value: stats.participants, hint: `Bugun: +${stats.registered_today}`, icon: Users, href: '/participants' },
        { label: "Ro'yxatdan o'tmoqda", value: stats.registering, hint: "Anketani to'ldirmoqda", icon: UserPlus },
        {
            label: 'Baholanmagan videolar',
            value: stats.pending,
            hint: `Jami: ${stats.videos} · baholangan: ${stats.scored}`,
            icon: Video,
            href: '/submissions?status=pending',
        },
        {
            label: 'Apellyatsiyalar',
            value: stats.appeals_new,
            hint: stats.appeals_overdue ? `Muddati o'tgan: ${stats.appeals_overdue}` : "Muddati o'tgani yo'q",
            icon: stats.appeals_overdue ? Clock : MessageSquareWarning,
            href: '/appeals',
            danger: stats.appeals_overdue > 0,
        },
    ];

    return (
        <AppLayout breadcrumbs={breadcrumbs}>
            <Head title="Bosh sahifa" />
            <div className="flex flex-1 flex-col gap-4 p-4">
                <PageHeader title="Bosh sahifa" description="Seleksiya jarayoni bo'yicha umumiy ko'rsatkichlar" />

                <div className="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
                    {cards.map((c) => {
                        const body = (
                            <Card className={c.danger ? 'border-destructive' : undefined}>
                                <CardHeader className="flex flex-row items-center justify-between space-y-0 pb-2">
                                    <CardDescription>{c.label}</CardDescription>
                                    <c.icon className={c.danger ? 'text-destructive size-4' : 'text-muted-foreground size-4'} />
                                </CardHeader>
                                <CardContent>
                                    <div className="text-2xl font-bold">{c.value}</div>
                                    <p className={c.danger ? 'text-destructive text-xs' : 'text-muted-foreground text-xs'}>{c.hint}</p>
                                </CardContent>
                            </Card>
                        );
                        return c.href ? (
                            <Link key={c.label} href={c.href} className="block">
                                {body}
                            </Link>
                        ) : (
                            <div key={c.label}>{body}</div>
                        );
                    })}
                </div>

                <div className="grid gap-4 xl:grid-cols-5">
                    <Card className="xl:col-span-3">
                        <CardHeader className="flex flex-row items-center justify-between space-y-0">
                            <CardTitle>TOP-10 reyting</CardTitle>
                            <Button asChild variant="outline" size="sm">
                                <Link href="/participants?sort=score">To'liq reyting</Link>
                            </Button>
                        </CardHeader>
                        <CardContent>
                            <Table>
                                <TableHeader>
                                    <TableRow>
                                        <TableHead className="w-10">#</TableHead>
                                        <TableHead>ID</TableHead>
                                        <TableHead>F.I.Sh.</TableHead>
                                        <TableHead>Hudud</TableHead>
                                        <TableHead>Maktab / sinf</TableHead>
                                        <TableHead className="text-right">Ball</TableHead>
                                    </TableRow>
                                </TableHeader>
                                <TableBody>
                                    {top.map((p, i) => (
                                        <TableRow key={p.id}>
                                            <TableCell className="text-muted-foreground">{i + 1}</TableCell>
                                            <TableCell>
                                                <Link href={`/participants/${p.id}`} className="font-mono font-medium hover:underline">
                                                    {p.display_id}
                                                </Link>
                                            </TableCell>
                                            <TableCell>{auth.canSeePersonal ? p.full_name : <PersonalHidden />}</TableCell>
                                            <TableCell>{p.region ?? '—'}</TableCell>
                                            <TableCell>
                                                {p.school ?? '—'} / {p.grade ? `${p.grade}-sinf` : '—'}
                                            </TableCell>
                                            <TableCell className="text-right font-semibold">{formatScore(p.total_score)}</TableCell>
                                        </TableRow>
                                    ))}
                                    {top.length === 0 && (
                                        <TableRow>
                                            <TableCell colSpan={6} className="text-muted-foreground text-center">
                                                Hali baholangan ishtirokchi yo'q
                                            </TableCell>
                                        </TableRow>
                                    )}
                                </TableBody>
                            </Table>
                        </CardContent>
                    </Card>

                    <Card className="xl:col-span-2">
                        <CardHeader>
                            <CardTitle>Sinflar bo'yicha</CardTitle>
                        </CardHeader>
                        <CardContent className="grid gap-2">
                            {byGrade.map((g) => (
                                <Link
                                    key={g.grade}
                                    href={`/participants?grade=${g.grade}`}
                                    className="grid grid-cols-[4rem_1fr_3rem] items-center gap-2 text-sm"
                                >
                                    <span>{g.grade}-sinf</span>
                                    <div className="bg-muted h-2 rounded-full">
                                        <div className="bg-primary h-2 rounded-full" style={{ width: `${(g.participants / maxGrade) * 100}%` }} />
                                    </div>
                                    <span className="text-right tabular-nums">{g.participants}</span>
                                </Link>
                            ))}
                            {byGrade.length === 0 && <p className="text-muted-foreground text-sm">Ma'lumot yo'q</p>}
                        </CardContent>
                    </Card>
                </div>

                <Card>
                    <CardHeader>
                        <CardTitle>Hududlar kesimida faollik</CardTitle>
                    </CardHeader>
                    <CardContent>
                        <Table>
                            <TableHeader>
                                <TableRow>
                                    <TableHead>Hudud</TableHead>
                                    <TableHead className="w-1/2">Ishtirokchilar</TableHead>
                                    <TableHead className="text-right">Soni</TableHead>
                                    <TableHead className="text-right">O'rtacha ball</TableHead>
                                </TableRow>
                            </TableHeader>
                            <TableBody>
                                {byRegion.map((r) => (
                                    <TableRow key={r.id}>
                                        <TableCell>
                                            <Link href={`/participants?region=${r.id}`} className="hover:underline">
                                                {r.name}
                                            </Link>
                                            {r.type === 'city' && (
                                                <Badge variant="secondary" className="ml-2">
                                                    shahar
                                                </Badge>
                                            )}
                                        </TableCell>
                                        <TableCell>
                                            <div className="bg-muted h-2 rounded-full">
                                                <div
                                                    className="bg-primary h-2 rounded-full"
                                                    style={{ width: `${(r.participants / maxRegion) * 100}%` }}
                                                />
                                            </div>
                                        </TableCell>
                                        <TableCell className="text-right tabular-nums">{r.participants}</TableCell>
                                        <TableCell className="text-right tabular-nums">{formatScore(Number(r.avg_score))}</TableCell>
                                    </TableRow>
                                ))}
                            </TableBody>
                        </Table>
                    </CardContent>
                </Card>
            </div>
        </AppLayout>
    );
}
