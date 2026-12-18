import { EmptyRow } from '@/components/empty-row';
import { PageHeader } from '@/components/page-header';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';
import { Table, TableBody, TableCell, TableFooter, TableHead, TableHeader, TableRow } from '@/components/ui/table';
import AppLayout from '@/layouts/app-layout';
import { formatDate, formatDateTime } from '@/lib/format';
import { type BreadcrumbItem } from '@/types';
import { Head, router } from '@inertiajs/react';
import { ChevronDown, ChevronRight, Download, FileSpreadsheet, Send } from 'lucide-react';
import { Fragment, useState } from 'react';

interface Bucket {
    name: string;
    total: number;
    today: number;
    male: number;
    female: number;
    groups: Record<string, number>;
}

interface RegionStats extends Bucket {
    id: number;
    mahallas: Bucket[];
}

interface ReportRow {
    id: number;
    date: string;
    total: number;
    today: number;
    sent_at: string | null;
    created_at: string | null;
}

interface Props {
    stats: { totals: Bucket; regions: RegionStats[] };
    ageGroups: { value: number; label: string }[];
    reports: ReportRow[];
    reportTime: string;
    reportChatConfigured: boolean;
}

const breadcrumbs: BreadcrumbItem[] = [{ title: 'Statistika', href: '/statistics' }];

function Cells({ b, ageGroups }: { b: Bucket; ageGroups: Props['ageGroups'] }) {
    return (
        <>
            {ageGroups.map((g) => (
                <TableCell key={g.value} className="text-right tabular-nums">
                    {b.groups[g.value] || <span className="text-muted-foreground">0</span>}
                </TableCell>
            ))}
            <TableCell className="text-right tabular-nums">{b.male}</TableCell>
            <TableCell className="text-right tabular-nums">{b.female}</TableCell>
            <TableCell className="text-right font-semibold tabular-nums">{b.total}</TableCell>
            <TableCell className="text-right tabular-nums">{b.today > 0 ? <span className="text-emerald-600">+{b.today}</span> : '—'}</TableCell>
        </>
    );
}

export default function StatisticsIndex({ stats, ageGroups, reports, reportTime, reportChatConfigured }: Props) {
    const [open, setOpen] = useState<Record<number, boolean>>({});
    const [busy, setBusy] = useState(false);
    const { totals } = stats;

    const generate = (send: boolean) =>
        router.post('/statistics/reports', { send }, { preserveScroll: true, onStart: () => setBusy(true), onFinish: () => setBusy(false) });

    return (
        <AppLayout breadcrumbs={breadcrumbs}>
            <Head title="Statistika" />
            <div className="flex flex-1 flex-col gap-4 p-4">
                <PageHeader
                    title="Statistika"
                    description="Ro'yxatdan o'tgan o'quvchilar soni: tuman va mahalla kesimida, yosh guruhlari bo'yicha. Shaxsiy ma'lumot ko'rsatilmaydi."
                    actions={
                        <>
                            <Button variant="outline" disabled={busy} onClick={() => generate(false)}>
                                <FileSpreadsheet className="size-4" /> Hozir hisobot tayyorlash
                            </Button>
                            {reportChatConfigured && (
                                <Button disabled={busy} onClick={() => generate(true)}>
                                    <Send className="size-4" /> Tayyorlab yuborish
                                </Button>
                            )}
                        </>
                    }
                />

                <div className="grid gap-4 sm:grid-cols-2 lg:grid-cols-6">
                    <Card>
                        <CardHeader className="pb-2">
                            <CardDescription>Jami</CardDescription>
                            <CardTitle className="text-3xl tabular-nums">{totals.total}</CardTitle>
                        </CardHeader>
                        <CardContent className="text-muted-foreground text-xs">Bugun: +{totals.today}</CardContent>
                    </Card>
                    {ageGroups.map((g) => (
                        <Card key={g.value}>
                            <CardHeader className="pb-2">
                                <CardDescription>{g.label}</CardDescription>
                                <CardTitle className="text-3xl tabular-nums">{totals.groups[g.value] ?? 0}</CardTitle>
                            </CardHeader>
                        </Card>
                    ))}
                    <Card>
                        <CardHeader className="pb-2">
                            <CardDescription>O'g'il / qiz</CardDescription>
                            <CardTitle className="text-3xl tabular-nums">
                                {totals.male} / {totals.female}
                            </CardTitle>
                        </CardHeader>
                    </Card>
                </div>

                <Card>
                    <CardHeader>
                        <CardTitle>Tuman va mahallalar kesimida</CardTitle>
                        <CardDescription>Mahallalarni ko'rish uchun tuman qatorini bosing.</CardDescription>
                    </CardHeader>
                    <CardContent className="p-0">
                        <Table>
                            <TableHeader>
                                <TableRow>
                                    <TableHead>Tuman / mahalla</TableHead>
                                    {ageGroups.map((g) => (
                                        <TableHead key={g.value} className="text-right whitespace-nowrap">
                                            {g.label.replace(/ \(.*/, '')}
                                            <div className="text-muted-foreground text-[11px] font-normal">{g.label.match(/\((.*)\)/)?.[1]}</div>
                                        </TableHead>
                                    ))}
                                    <TableHead className="text-right">O'g'il</TableHead>
                                    <TableHead className="text-right">Qiz</TableHead>
                                    <TableHead className="text-right">Jami</TableHead>
                                    <TableHead className="text-right">Bugun</TableHead>
                                </TableRow>
                            </TableHeader>
                            <TableBody>
                                {stats.regions.map((r) => (
                                    <Fragment key={r.id}>
                                        <TableRow
                                            className={r.mahallas.length ? 'cursor-pointer' : undefined}
                                            onClick={() => r.mahallas.length && setOpen((o) => ({ ...o, [r.id]: !o[r.id] }))}
                                        >
                                            <TableCell className="font-medium">
                                                <span className="inline-flex items-center gap-1">
                                                    {r.mahallas.length ? (
                                                        open[r.id] ? (
                                                            <ChevronDown className="size-4" />
                                                        ) : (
                                                            <ChevronRight className="size-4" />
                                                        )
                                                    ) : (
                                                        <span className="size-4" />
                                                    )}
                                                    {r.name}
                                                </span>
                                            </TableCell>
                                            <Cells b={r} ageGroups={ageGroups} />
                                        </TableRow>
                                        {open[r.id] &&
                                            r.mahallas.map((m) => (
                                                <TableRow key={`${r.id}-${m.name}`} className="bg-muted/40">
                                                    <TableCell className="text-muted-foreground pl-10">{m.name}</TableCell>
                                                    <Cells b={m} ageGroups={ageGroups} />
                                                </TableRow>
                                            ))}
                                    </Fragment>
                                ))}
                            </TableBody>
                            <TableFooter>
                                <TableRow>
                                    <TableCell className="font-semibold">Jami</TableCell>
                                    <Cells b={totals} ageGroups={ageGroups} />
                                </TableRow>
                            </TableFooter>
                        </Table>
                    </CardContent>
                </Card>

                <Card>
                    <CardHeader>
                        <CardTitle>Kunlik hisobotlar arxivi</CardTitle>
                        <CardDescription>
                            Har kuni soat {reportTime} da avtomatik tayyorlanadi
                            {reportChatConfigured
                                ? ' va Telegram chatga yuboriladi.'
                                : ". Telegram'ga yuborish uchun Platforma sozlamalarida chat ID kiriting."}
                        </CardDescription>
                    </CardHeader>
                    <CardContent className="p-0">
                        <Table>
                            <TableHeader>
                                <TableRow>
                                    <TableHead>Sana</TableHead>
                                    <TableHead className="text-right">Jami</TableHead>
                                    <TableHead className="text-right">Shu kuni</TableHead>
                                    <TableHead>Tayyorlangan</TableHead>
                                    <TableHead>Telegram</TableHead>
                                    <TableHead className="w-16" />
                                </TableRow>
                            </TableHeader>
                            <TableBody>
                                {reports.length === 0 && <EmptyRow colSpan={6}>Hali hisobot yo'q.</EmptyRow>}
                                {reports.map((r) => (
                                    <TableRow key={r.id}>
                                        <TableCell className="font-medium">{formatDate(r.date)}</TableCell>
                                        <TableCell className="text-right tabular-nums">{r.total}</TableCell>
                                        <TableCell className="text-right tabular-nums">+{r.today}</TableCell>
                                        <TableCell className="text-muted-foreground">{formatDateTime(r.created_at)}</TableCell>
                                        <TableCell>
                                            {r.sent_at ? (
                                                <Badge variant="outline">Yuborilgan</Badge>
                                            ) : (
                                                <Badge variant="secondary">Yuborilmagan</Badge>
                                            )}
                                        </TableCell>
                                        <TableCell className="text-right">
                                            <Button asChild size="icon" variant="ghost" aria-label="Yuklab olish">
                                                <a href={`/statistics/reports/${r.id}`}>
                                                    <Download className="size-4" />
                                                </a>
                                            </Button>
                                        </TableCell>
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
