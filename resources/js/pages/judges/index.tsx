import { ConfirmDelete } from '@/components/confirm-delete';
import InputError from '@/components/input-error';
import { PageHeader } from '@/components/page-header';
import { Alert, AlertDescription, AlertTitle } from '@/components/ui/alert';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent } from '@/components/ui/card';
import { Dialog, DialogContent, DialogDescription, DialogFooter, DialogHeader, DialogTitle, DialogTrigger } from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Switch } from '@/components/ui/switch';
import { Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from '@/components/ui/table';
import { Tooltip, TooltipContent, TooltipTrigger } from '@/components/ui/tooltip';
import AppLayout from '@/layouts/app-layout';
import { formatDateTime, formatScore } from '@/lib/format';
import { type BreadcrumbItem, type SharedData } from '@/types';
import { Head, router, useForm, usePage } from '@inertiajs/react';
import { AlertTriangle, Copy, KeyRound, Plus } from 'lucide-react';
import { type FormEvent, useState } from 'react';
import { toast } from 'sonner';

interface JudgeRow {
    id: number;
    name: string;
    is_active: boolean;
    connected: boolean;
    has_pending_code: boolean;
    joined_at: string | null;
    last_active_at: string | null;
    scores_count: number;
    avg_score: number | null;
    avg_deviation: number | null;
}

const breadcrumbs: BreadcrumbItem[] = [{ title: 'Hakamlar', href: '/judges' }];

function AddJudge() {
    const [open, setOpen] = useState(false);
    const form = useForm({ name: '' });

    const submit = (e: FormEvent) => {
        e.preventDefault();
        form.post('/judges', { preserveScroll: true, onSuccess: () => (form.reset(), setOpen(false)) });
    };

    return (
        <Dialog open={open} onOpenChange={setOpen}>
            <DialogTrigger asChild>
                <Button>
                    <Plus className="size-4" /> Hakam qo'shish
                </Button>
            </DialogTrigger>
            <DialogContent>
                <form onSubmit={submit} className="grid gap-4">
                    <DialogHeader>
                        <DialogTitle>Yangi hakam</DialogTitle>
                        <DialogDescription>Saqlangach bir martalik ulanish kodi beriladi. Hakam uni hakamlar botiga yuboradi.</DialogDescription>
                    </DialogHeader>
                    <div className="grid gap-2">
                        <Label htmlFor="judge-name">F.I.Sh.</Label>
                        <Input id="judge-name" value={form.data.name} onChange={(e) => form.setData('name', e.target.value)} autoFocus />
                        <InputError message={form.errors.name} />
                    </div>
                    <DialogFooter>
                        <Button type="submit" disabled={form.processing}>
                            Saqlash
                        </Button>
                    </DialogFooter>
                </form>
            </DialogContent>
        </Dialog>
    );
}

export default function JudgesIndex({
    judges,
    deviationWarning,
    botUsername,
}: {
    judges: JudgeRow[];
    deviationWarning: number;
    botUsername: string | null;
}) {
    const { flash } = usePage<SharedData>().props;
    const invite = flash?.invite;

    const copy = (text: string) => navigator.clipboard.writeText(text).then(() => toast.success('Nusxa olindi'));

    return (
        <AppLayout breadcrumbs={breadcrumbs}>
            <Head title="Hakamlar" />
            <div className="flex flex-1 flex-col gap-4 p-4">
                <PageHeader
                    title="Hakamlar"
                    description="Hakamlar videolarni alohida Telegram botda baholaydi va faqat ishtirokchi ID raqamini ko'radi."
                    actions={<AddJudge />}
                />

                {invite && (
                    <Alert>
                        <KeyRound className="size-4" />
                        <AlertTitle>{invite.judge} uchun ulanish kodi</AlertTitle>
                        <AlertDescription className="grid gap-2">
                            <div className="flex items-center gap-2">
                                <code className="bg-muted rounded px-2 py-1 font-mono text-lg tracking-widest">{invite.code}</code>
                                <Button size="sm" variant="outline" onClick={() => copy(invite.code)}>
                                    <Copy className="size-4" /> Nusxa
                                </Button>
                            </div>
                            <span>
                                Kod faqat hozir ko'rsatiladi va bir marta ishlaydi. Hakam {botUsername ? `@${botUsername}` : 'hakamlar botiga'} /start
                                bosib, shu kodni yuboradi.
                            </span>
                        </AlertDescription>
                    </Alert>
                )}

                <Card>
                    <CardContent className="p-0">
                        <Table>
                            <TableHeader>
                                <TableRow>
                                    <TableHead>Hakam</TableHead>
                                    <TableHead>Telegram</TableHead>
                                    <TableHead className="text-right">Baholagan</TableHead>
                                    <TableHead className="text-right">O'rtacha bali</TableHead>
                                    <TableHead className="text-right">Chetlanish</TableHead>
                                    <TableHead>Oxirgi faollik</TableHead>
                                    <TableHead>Faol</TableHead>
                                    <TableHead className="w-24" />
                                </TableRow>
                            </TableHeader>
                            <TableBody>
                                {judges.map((j) => {
                                    const suspicious = j.avg_deviation !== null && j.avg_deviation >= deviationWarning;
                                    return (
                                        <TableRow key={j.id}>
                                            <TableCell className="font-medium">{j.name}</TableCell>
                                            <TableCell>
                                                {j.connected ? (
                                                    <Badge variant="outline">Ulangan</Badge>
                                                ) : j.has_pending_code ? (
                                                    <Badge variant="secondary">Kod kutilmoqda</Badge>
                                                ) : (
                                                    <Badge variant="secondary">Ulanmagan</Badge>
                                                )}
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
                                                <Button
                                                    size="icon"
                                                    variant="ghost"
                                                    title="Yangi ulanish kodi"
                                                    onClick={() =>
                                                        confirm('Yangi kod berilsa, hakamning hozirgi Telegram ulanishi uziladi. Davom etasizmi?') &&
                                                        router.post(`/judges/${j.id}/code`, {}, { preserveScroll: true })
                                                    }
                                                >
                                                    <KeyRound className="size-4" />
                                                </Button>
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
                                            Hali hakam qo'shilmagan
                                        </TableCell>
                                    </TableRow>
                                )}
                            </TableBody>
                        </Table>
                    </CardContent>
                </Card>
                <p className="text-muted-foreground text-xs">
                    Chetlanish — hakam bergan ball yakuniy (o'rtacha) baldan o'rtacha qancha farq qilishi. {deviationWarning} va undan ko'p bo'lsa
                    qizil bilan belgilanadi.
                </p>
            </div>
        </AppLayout>
    );
}
