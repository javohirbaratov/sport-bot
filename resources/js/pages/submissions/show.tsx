import InputError from '@/components/input-error';
import { PageHeader } from '@/components/page-header';
import { PersonalHidden } from '@/components/personal-hidden';
import { Alert, AlertDescription, AlertTitle } from '@/components/ui/alert';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Dialog, DialogContent, DialogDescription, DialogFooter, DialogHeader, DialogTitle, DialogTrigger } from '@/components/ui/dialog';
import { Label } from '@/components/ui/label';
import { Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from '@/components/ui/table';
import { Textarea } from '@/components/ui/textarea';
import AppLayout from '@/layouts/app-layout';
import { formatBytes, formatDateTime, formatDuration, formatScore, statusVariant } from '@/lib/format';
import { type BreadcrumbItem, type ParticipantRow, type SharedData, type SubmissionRow } from '@/types';
import { Head, Link, useForm, usePage } from '@inertiajs/react';
import { Download, RotateCcw } from 'lucide-react';
import { type FormEvent, useState } from 'react';

interface Props {
    submission: SubmissionRow & {
        file_size: number | null;
        duration: number | null;
        video_url: string;
        task_description: string;
    };
    participant: ParticipantRow;
    judgesPerSubmission: number;
}

function ReturnDialog({ id }: { id: number }) {
    const [open, setOpen] = useState(false);
    const form = useForm({ reason: '' });

    const submit = (e: FormEvent) => {
        e.preventDefault();
        form.post(`/submissions/${id}/return`, { preserveScroll: true, onSuccess: () => setOpen(false) });
    };

    return (
        <Dialog open={open} onOpenChange={setOpen}>
            <DialogTrigger asChild>
                <Button variant="destructive">
                    <RotateCcw className="size-4" /> Qayta yuklashga qaytarish
                </Button>
            </DialogTrigger>
            <DialogContent>
                <form onSubmit={submit} className="grid gap-4">
                    <DialogHeader>
                        <DialogTitle>Videoni qaytarish</DialogTitle>
                        <DialogDescription>
                            Hakam baholari bekor qilinadi. Ishtirokchiga sabab bilan xabar boradi va u shu topshiriqqa yangi video yuboradi.
                        </DialogDescription>
                    </DialogHeader>
                    <div className="grid gap-2">
                        <Label htmlFor="reason">Sabab (ishtirokchiga ko'rinadi)</Label>
                        <Textarea
                            id="reason"
                            rows={3}
                            value={form.data.reason}
                            onChange={(e) => form.setData('reason', e.target.value)}
                            placeholder="Masalan: video xira, mashq to'liq ko'rinmaydi"
                        />
                        <InputError message={form.errors.reason} />
                    </div>
                    <DialogFooter>
                        <Button type="button" variant="outline" onClick={() => setOpen(false)}>
                            Bekor qilish
                        </Button>
                        <Button type="submit" variant="destructive" disabled={form.processing}>
                            Qaytarish
                        </Button>
                    </DialogFooter>
                </form>
            </DialogContent>
        </Dialog>
    );
}

export default function SubmissionShow({ submission: s, participant: p, judgesPerSubmission }: Props) {
    const { auth } = usePage<SharedData>().props;
    const [videoError, setVideoError] = useState(false);
    const breadcrumbs: BreadcrumbItem[] = [
        { title: 'Videolar', href: '/submissions' },
        { title: `${p.display_id} — ${s.task.title}`, href: `/submissions/${s.id}` },
    ];

    return (
        <AppLayout breadcrumbs={breadcrumbs}>
            <Head title={`${p.display_id} — ${s.task.title}`} />
            <div className="flex flex-1 flex-col gap-4 p-4">
                <PageHeader
                    title={`${p.display_id} — ${s.task.title}`}
                    description={s.task.stage}
                    actions={
                        <>
                            <Button asChild variant="outline">
                                <a href={s.video_url} download>
                                    <Download className="size-4" /> Yuklab olish
                                </a>
                            </Button>
                            {s.status !== 'returned' && <ReturnDialog id={s.id} />}
                        </>
                    }
                />

                {s.status === 'returned' && (
                    <Alert variant="destructive">
                        <AlertTitle>Qayta yuklashga qaytarilgan</AlertTitle>
                        <AlertDescription>{s.return_reason}</AlertDescription>
                    </Alert>
                )}

                <div className="grid gap-4 lg:grid-cols-3">
                    <Card className="lg:col-span-2">
                        <CardContent className="p-4">
                            {videoError ? (
                                <div className="text-muted-foreground flex aspect-video items-center justify-center rounded-md border text-sm">
                                    Videoni yuklab bo'lmadi. Telegram ulanishini tekshiring.
                                </div>
                            ) : (
                                <video
                                    src={s.video_url}
                                    controls
                                    preload="metadata"
                                    className="max-h-[70vh] w-full rounded-md bg-black"
                                    onError={() => setVideoError(true)}
                                />
                            )}
                            <p className="text-muted-foreground mt-2 text-xs">
                                Hajmi: {formatBytes(s.file_size)} · Davomiyligi: {formatDuration(s.duration)} · Yuborilgan:{' '}
                                {formatDateTime(s.created_at)}
                            </p>
                        </CardContent>
                    </Card>

                    <div className="grid content-start gap-4">
                        <Card>
                            <CardHeader>
                                <CardTitle className="flex items-center justify-between">
                                    Baholash <Badge variant={statusVariant[s.status]}>{s.status_label}</Badge>
                                </CardTitle>
                            </CardHeader>
                            <CardContent className="grid gap-3">
                                <div className="text-3xl font-bold">{formatScore(s.final_score)}</div>
                                <p className="text-muted-foreground text-xs">
                                    {s.scores_count} / {judgesPerSubmission} hakam baholagan
                                </p>
                                <Table>
                                    <TableHeader>
                                        <TableRow>
                                            <TableHead>Hakam</TableHead>
                                            <TableHead className="text-right">Ball</TableHead>
                                        </TableRow>
                                    </TableHeader>
                                    <TableBody>
                                        {s.scores.map((sc, i) => (
                                            <TableRow key={i}>
                                                <TableCell>
                                                    {sc.judge}
                                                    <div className="text-muted-foreground text-xs">{formatDateTime(sc.at)}</div>
                                                </TableCell>
                                                <TableCell className="text-right font-semibold">{sc.score}</TableCell>
                                            </TableRow>
                                        ))}
                                        {s.scores.length === 0 && (
                                            <TableRow>
                                                <TableCell colSpan={2} className="text-muted-foreground text-center">
                                                    Hali baho yo'q
                                                </TableCell>
                                            </TableRow>
                                        )}
                                    </TableBody>
                                </Table>
                            </CardContent>
                        </Card>

                        <Card>
                            <CardHeader>
                                <CardTitle>Ishtirokchi</CardTitle>
                            </CardHeader>
                            <CardContent className="grid gap-1 text-sm">
                                <Link href={`/participants/${p.id}`} className="font-mono font-medium hover:underline">
                                    {p.display_id}
                                </Link>
                                <div>{auth.canSeePersonal ? p.full_name : <PersonalHidden />}</div>
                                <div className="text-muted-foreground">
                                    {p.region ?? '—'} · {p.school ?? '—'}-maktab · {p.grade ?? '—'}-sinf
                                </div>
                            </CardContent>
                        </Card>

                        <Card>
                            <CardHeader>
                                <CardTitle>Topshiriq</CardTitle>
                            </CardHeader>
                            <CardContent className="text-sm whitespace-pre-wrap">{s.task_description}</CardContent>
                        </Card>
                    </div>
                </div>
            </div>
        </AppLayout>
    );
}
