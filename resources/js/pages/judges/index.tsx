import { ConfirmDelete } from '@/components/confirm-delete';
import InputError from '@/components/input-error';
import { PageHeader } from '@/components/page-header';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';
import { Dialog, DialogContent, DialogDescription, DialogFooter, DialogHeader, DialogTitle } from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Switch } from '@/components/ui/switch';
import { Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from '@/components/ui/table';
import { Tooltip, TooltipContent, TooltipTrigger } from '@/components/ui/tooltip';
import AppLayout from '@/layouts/app-layout';
import { formatDateTime, formatScore } from '@/lib/format';
import { type BreadcrumbItem } from '@/types';
import { Head, router, useForm } from '@inertiajs/react';
import { AlertTriangle, Check, X } from 'lucide-react';
import { type FormEvent, useState } from 'react';

interface PendingRow {
    id: number;
    name: string;
    phone: string | null;
    username: string | null;
    requested_at: string | null;
}

interface JudgeRow {
    id: number;
    name: string;
    phone: string | null;
    username: string | null;
    is_active: boolean;
    approved_at: string | null;
    joined_at: string | null;
    last_active_at: string | null;
    scores_count: number;
    avg_score: number | null;
    avg_deviation: number | null;
}

interface Props {
    pending: PendingRow[];
    judges: JudgeRow[];
    deviationWarning: number;
    botUsername: string | null;
}

const breadcrumbs: BreadcrumbItem[] = [{ title: 'Hakamlar', href: '/judges' }];

function Contact({ phone, username }: { phone: string | null; username: string | null }) {
    return (
        <div className="text-sm">
            <div className="whitespace-nowrap">{phone ?? '—'}</div>
            {username && (
                <a href={`https://t.me/${username}`} target="_blank" rel="noreferrer" className="text-muted-foreground text-xs hover:underline">
                    @{username}
                </a>
            )}
        </div>
    );
}

/** Tasdiqlashda admin hakamning F.I.Sh.ini aniqlashtiradi (Telegram'dagi ism har doim to'liq emas). */
function ApproveDialog({ judge, onClose }: { judge: PendingRow; onClose: () => void }) {
    const form = useForm({ name: judge.name });

    const submit = (e: FormEvent) => {
        e.preventDefault();
        form.post(`/judges/${judge.id}/approve`, { preserveScroll: true, onSuccess: onClose });
    };

    return (
        <Dialog open onOpenChange={(v) => !v && onClose()}>
            <DialogContent>
                <form onSubmit={submit} className="grid gap-4">
                    <DialogHeader>
                        <DialogTitle>Hakamni tasdiqlash</DialogTitle>
                        <DialogDescription>
                            {judge.phone}
                            {judge.username ? ` · @${judge.username}` : ''}. Tasdiqlangach unga botda xabar boradi va u videolarni baholay boshlaydi.
                        </DialogDescription>
                    </DialogHeader>
                    <div className="grid gap-2">
                        <Label htmlFor="judge-name">F.I.Sh. (admin panelda shunday ko'rinadi)</Label>
                        <Input id="judge-name" value={form.data.name} onChange={(e) => form.setData('name', e.target.value)} autoFocus />
                        <InputError message={form.errors.name} />
                    </div>
                    <DialogFooter>
                        <Button type="button" variant="outline" onClick={onClose}>
                            Bekor qilish
                        </Button>
                        <Button type="submit" disabled={form.processing}>
                            <Check className="size-4" /> Tasdiqlash
                        </Button>
                    </DialogFooter>
                </form>
            </DialogContent>
        </Dialog>
    );
}

export default function JudgesIndex({ pending, judges, deviationWarning, botUsername }: Props) {
    const [approving, setApproving] = useState<PendingRow | null>(null);

    const reject = (j: PendingRow) => {
        if (confirm(`${j.name} (${j.phone ?? '—'}) so'rovini rad etasizmi? Unga botda xabar boradi.`)) {
            router.post(`/judges/${j.id}/reject`, {}, { preserveScroll: true });
        }
    };

    return (
        <AppLayout breadcrumbs={breadcrumbs}>
            <Head title="Hakamlar" />
            <div className="flex flex-1 flex-col gap-4 p-4">
                <PageHeader
                    title="Hakamlar"
                    description={`Hakam ${botUsername ? `@${botUsername}` : 'hakamlar botiga'} /start bosib telefon raqamini yuboradi. Siz tasdiqlaganingizdan keyin u videolarni baholay oladi va faqat ishtirokchi ID raqamini ko'radi.`}
                />

                <Card className={pending.length ? 'border-primary' : undefined}>
                    <CardHeader>
                        <CardTitle className="flex items-center gap-2">
                            Yangi so'rovlar {pending.length > 0 && <Badge>{pending.length}</Badge>}
                        </CardTitle>
                        <CardDescription>Faqat o'zingiz taniydigan komissiya a'zolarini tasdiqlang.</CardDescription>
                    </CardHeader>
                    <CardContent className="p-0">
                        <Table>
                            <TableHeader>
                                <TableRow>
                                    <TableHead>Telegram'dagi ismi</TableHead>
                                    <TableHead>Telefon</TableHead>
                                    <TableHead>So'rov vaqti</TableHead>
                                    <TableHead className="w-64" />
                                </TableRow>
                            </TableHeader>
                            <TableBody>
                                {pending.map((j) => (
                                    <TableRow key={j.id}>
                                        <TableCell className="font-medium">{j.name}</TableCell>
                                        <TableCell>
                                            <Contact phone={j.phone} username={j.username} />
                                        </TableCell>
                                        <TableCell className="text-muted-foreground">{formatDateTime(j.requested_at)}</TableCell>
                                        <TableCell className="text-right">
                                            <div className="flex justify-end gap-2">
                                                <Button size="sm" onClick={() => setApproving(j)}>
                                                    <Check className="size-4" /> Tasdiqlash
                                                </Button>
                                                <Button size="sm" variant="outline" onClick={() => reject(j)}>
                                                    <X className="size-4" /> Rad etish
                                                </Button>
                                            </div>
                                        </TableCell>
                                    </TableRow>
                                ))}
                                {pending.length === 0 && (
                                    <TableRow>
                                        <TableCell colSpan={4} className="text-muted-foreground h-16 text-center">
                                            Yangi so'rov yo'q
                                        </TableCell>
                                    </TableRow>
                                )}
                            </TableBody>
                        </Table>
                    </CardContent>
                </Card>

                <Card>
                    <CardHeader>
                        <CardTitle>Komissiya a'zolari</CardTitle>
                    </CardHeader>
                    <CardContent className="p-0">
                        <Table>
                            <TableHeader>
                                <TableRow>
                                    <TableHead>Hakam</TableHead>
                                    <TableHead>Telefon</TableHead>
                                    <TableHead className="text-right">Baholagan</TableHead>
                                    <TableHead className="text-right">O'rtacha bali</TableHead>
                                    <TableHead className="text-right">Chetlanish</TableHead>
                                    <TableHead>Oxirgi faollik</TableHead>
                                    <TableHead>Faol</TableHead>
                                    <TableHead className="w-12" />
                                </TableRow>
                            </TableHeader>
                            <TableBody>
                                {judges.map((j) => {
                                    const suspicious = j.avg_deviation !== null && j.avg_deviation >= deviationWarning;
                                    return (
                                        <TableRow key={j.id}>
                                            <TableCell>
                                                <div className="font-medium">{j.name}</div>
                                                <div className="text-muted-foreground text-xs">Tasdiqlangan: {formatDateTime(j.approved_at)}</div>
                                            </TableCell>
                                            <TableCell>
                                                <Contact phone={j.phone} username={j.username} />
                                            </TableCell>
                                            <TableCell className="text-right tabular-nums">{j.scores_count}</TableCell>
                                            <TableCell className="text-right tabular-nums">{formatScore(j.avg_score)}</TableCell>
                                            <TableCell className="text-right tabular-nums">
                                                {suspicious ? (
                                                    <Tooltip>
                                                        <TooltipTrigger className="text-destructive inline-flex items-center gap-1 font-semibold">
                                                            <AlertTriangle className="size-4" /> ±{formatScore(j.avg_deviation)}
                                                        </TooltipTrigger>
                                                        <TooltipContent>Baholari boshqa hakamlar o'rtachasidan keskin farq qiladi</TooltipContent>
                                                    </Tooltip>
                                                ) : j.avg_deviation !== null ? (
                                                    `±${formatScore(j.avg_deviation)}`
                                                ) : (
                                                    '—'
                                                )}
                                            </TableCell>
                                            <TableCell className="text-muted-foreground">{formatDateTime(j.last_active_at)}</TableCell>
                                            <TableCell>
                                                <Switch
                                                    checked={j.is_active}
                                                    onCheckedChange={(is_active) =>
                                                        router.put(`/judges/${j.id}`, { name: j.name, is_active }, { preserveScroll: true })
                                                    }
                                                />
                                            </TableCell>
                                            <TableCell className="text-right">
                                                <ConfirmDelete
                                                    url={`/judges/${j.id}`}
                                                    title="Hakamni o'chirasizmi?"
                                                    description={`${j.name} ro'yxatdan o'chiriladi.`}
                                                />
                                            </TableCell>
                                        </TableRow>
                                    );
                                })}
                                {judges.length === 0 && (
                                    <TableRow>
                                        <TableCell colSpan={8} className="text-muted-foreground h-24 text-center">
                                            Hali tasdiqlangan hakam yo'q
                                        </TableCell>
                                    </TableRow>
                                )}
                            </TableBody>
                        </Table>
                    </CardContent>
                </Card>
                <p className="text-muted-foreground text-xs">
                    Chetlanish — hakam bergan ball yakuniy (o'rtacha) baldan o'rtacha qancha farq qilishi. {deviationWarning} va undan ko'p bo'lsa
                    qizil bilan belgilanadi. Faolni o'chirsangiz, hakam baholashni to'xtatadi va unga botda xabar boradi.
                </p>
            </div>
            {approving && <ApproveDialog judge={approving} onClose={() => setApproving(null)} />}
        </AppLayout>
    );
}
