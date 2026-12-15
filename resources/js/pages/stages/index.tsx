import { ConfirmDelete } from '@/components/confirm-delete';
import InputError from '@/components/input-error';
import { PageHeader } from '@/components/page-header';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';
import { Checkbox } from '@/components/ui/checkbox';
import { Dialog, DialogContent, DialogDescription, DialogFooter, DialogHeader, DialogTitle } from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Switch } from '@/components/ui/switch';
import { Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from '@/components/ui/table';
import { Textarea } from '@/components/ui/textarea';
import AppLayout from '@/layouts/app-layout';
import { type BreadcrumbItem, type StageItem, type TaskItem } from '@/types';
import { Head, router, useForm } from '@inertiajs/react';
import { Pencil, Plus, Video } from 'lucide-react';
import { type FormEvent, useState } from 'react';

const breadcrumbs: BreadcrumbItem[] = [{ title: 'Bosqich va topshiriqlar', href: '/stages' }];

type TaskFormData = {
    stage_id: number;
    title: string;
    description: string;
    position: number;
    is_active: boolean;
    sample_video: File | null;
    remove_sample: boolean;
};

function TaskDialog({ stage, task, open, onClose }: { stage: StageItem; task: TaskItem | null; open: boolean; onClose: () => void }) {
    const nextPosition = Math.max(0, ...stage.tasks.map((t) => t.position)) + 1;
    const form = useForm<TaskFormData>({
        stage_id: stage.id,
        title: task?.title ?? '',
        description: task?.description ?? '',
        position: task?.position ?? nextPosition,
        is_active: task?.is_active ?? true,
        sample_video: null,
        remove_sample: false,
    });

    const submit = (e: FormEvent) => {
        e.preventDefault();
        const options = { preserveScroll: true, forceFormData: true, onSuccess: () => onClose() };
        if (task) {
            form.transform((data) => ({ ...data, _method: 'put' }));
            form.post(`/tasks/${task.id}`, options);
        } else {
            form.post('/tasks', options);
        }
    };

    return (
        <Dialog open={open} onOpenChange={(v) => !v && onClose()}>
            <DialogContent className="sm:max-w-lg">
                <form onSubmit={submit} className="grid gap-4">
                    <DialogHeader>
                        <DialogTitle>{task ? 'Topshiriqni tahrirlash' : 'Yangi topshiriq'}</DialogTitle>
                        <DialogDescription>
                            {stage.number}-bosqich: {stage.title}
                        </DialogDescription>
                    </DialogHeader>

                    <div className="grid gap-2">
                        <Label htmlFor="title">Sarlavha</Label>
                        <Input
                            id="title"
                            value={form.data.title}
                            onChange={(e) => form.setData('title', e.target.value)}
                            placeholder="Masalan: Jonglyorlik"
                        />
                        <InputError message={form.errors.title} />
                    </div>

                    <div className="grid gap-2">
                        <Label htmlFor="description">Topshiriq matni (botda ko'rinadi)</Label>
                        <Textarea
                            id="description"
                            rows={5}
                            value={form.data.description}
                            onChange={(e) => form.setData('description', e.target.value)}
                        />
                        <InputError message={form.errors.description} />
                    </div>

                    <div className="grid gap-2">
                        <Label htmlFor="sample_video">Namunaviy video (ixtiyoriy, 20 MB gacha)</Label>
                        {task?.sample_video_url && !form.data.remove_sample && !form.data.sample_video && (
                            <div className="flex items-center justify-between rounded-md border p-2 text-sm">
                                <a
                                    href={task.sample_video_url}
                                    target="_blank"
                                    rel="noreferrer"
                                    className="inline-flex items-center gap-1 hover:underline"
                                >
                                    <Video className="size-4" /> Joriy namuna
                                </a>
                                <Button type="button" size="sm" variant="ghost" onClick={() => form.setData('remove_sample', true)}>
                                    Olib tashlash
                                </Button>
                            </div>
                        )}
                        <Input
                            id="sample_video"
                            type="file"
                            accept="video/mp4,video/quicktime,video/webm"
                            onChange={(e) => form.setData('sample_video', e.target.files?.[0] ?? null)}
                        />
                        <InputError message={form.errors.sample_video} />
                    </div>

                    <div className="grid grid-cols-2 items-end gap-4">
                        <div className="grid gap-2">
                            <Label htmlFor="position">Tartib raqami</Label>
                            <Input
                                id="position"
                                type="number"
                                min={0}
                                value={form.data.position}
                                onChange={(e) => form.setData('position', Number(e.target.value))}
                            />
                            <InputError message={form.errors.position} />
                        </div>
                        <label className="flex items-center gap-2 pb-2 text-sm">
                            <Checkbox checked={form.data.is_active} onCheckedChange={(v) => form.setData('is_active', v === true)} />
                            Faol (botda beriladi)
                        </label>
                    </div>

                    <DialogFooter>
                        <Button type="button" variant="outline" onClick={onClose}>
                            Bekor qilish
                        </Button>
                        <Button type="submit" disabled={form.processing}>
                            {form.progress ? `Yuklanmoqda ${form.progress.percentage}%` : 'Saqlash'}
                        </Button>
                    </DialogFooter>
                </form>
            </DialogContent>
        </Dialog>
    );
}

function StageEditDialog({ stage, open, onClose }: { stage: StageItem; open: boolean; onClose: () => void }) {
    const form = useForm({ title: stage.title, description: stage.description ?? '', is_open: stage.is_open });

    const submit = (e: FormEvent) => {
        e.preventDefault();
        form.put(`/stages/${stage.id}`, { preserveScroll: true, onSuccess: () => onClose() });
    };

    return (
        <Dialog open={open} onOpenChange={(v) => !v && onClose()}>
            <DialogContent>
                <form onSubmit={submit} className="grid gap-4">
                    <DialogHeader>
                        <DialogTitle>{stage.number}-bosqich</DialogTitle>
                    </DialogHeader>
                    <div className="grid gap-2">
                        <Label htmlFor="stage-title">Nomi</Label>
                        <Input id="stage-title" value={form.data.title} onChange={(e) => form.setData('title', e.target.value)} />
                        <InputError message={form.errors.title} />
                    </div>
                    <div className="grid gap-2">
                        <Label htmlFor="stage-description">Tavsif</Label>
                        <Textarea
                            id="stage-description"
                            rows={3}
                            value={form.data.description}
                            onChange={(e) => form.setData('description', e.target.value)}
                        />
                    </div>
                    <DialogFooter>
                        <Button type="button" variant="outline" onClick={onClose}>
                            Bekor qilish
                        </Button>
                        <Button type="submit" disabled={form.processing}>
                            Saqlash
                        </Button>
                    </DialogFooter>
                </form>
            </DialogContent>
        </Dialog>
    );
}

function StageCard({ stage }: { stage: StageItem }) {
    const [taskDialog, setTaskDialog] = useState<{ task: TaskItem | null } | null>(null);
    const [editStage, setEditStage] = useState(false);

    const toggleOpen = (is_open: boolean) =>
        router.put(`/stages/${stage.id}`, { title: stage.title, description: stage.description, is_open }, { preserveScroll: true });

    return (
        <Card>
            <CardHeader className="flex flex-row flex-wrap items-start justify-between gap-3 space-y-0">
                <div>
                    <CardTitle className="flex items-center gap-2">
                        {stage.number}-bosqich: {stage.title}
                        <Button size="icon" variant="ghost" className="size-7" onClick={() => setEditStage(true)} aria-label="Bosqichni tahrirlash">
                            <Pencil className="size-3.5" />
                        </Button>
                    </CardTitle>
                    {stage.description && <CardDescription>{stage.description}</CardDescription>}
                </div>
                <div className="flex items-center gap-4">
                    <label className="flex items-center gap-2 text-sm">
                        <Switch checked={stage.is_open} onCheckedChange={toggleOpen} />
                        {stage.is_open ? <Badge>Ochiq</Badge> : <Badge variant="secondary">Yopiq</Badge>}
                    </label>
                    <Button size="sm" onClick={() => setTaskDialog({ task: null })}>
                        <Plus className="size-4" /> Topshiriq
                    </Button>
                </div>
            </CardHeader>
            <CardContent className="p-0">
                <Table>
                    <TableHeader>
                        <TableRow>
                            <TableHead className="w-12">№</TableHead>
                            <TableHead>Topshiriq</TableHead>
                            <TableHead>Namuna</TableHead>
                            <TableHead>Holati</TableHead>
                            <TableHead className="text-right">Videolar</TableHead>
                            <TableHead className="w-24" />
                        </TableRow>
                    </TableHeader>
                    <TableBody>
                        {stage.tasks.map((t) => (
                            <TableRow key={t.id}>
                                <TableCell className="text-muted-foreground">{t.position}</TableCell>
                                <TableCell>
                                    <div className="font-medium">{t.title}</div>
                                    <div className="text-muted-foreground line-clamp-2 max-w-xl text-xs">{t.description}</div>
                                </TableCell>
                                <TableCell>
                                    {t.sample_video_url ? (
                                        <a
                                            href={t.sample_video_url}
                                            target="_blank"
                                            rel="noreferrer"
                                            className="inline-flex items-center gap-1 text-sm hover:underline"
                                        >
                                            <Video className="size-4" /> bor
                                        </a>
                                    ) : (
                                        <span className="text-muted-foreground text-sm">—</span>
                                    )}
                                </TableCell>
                                <TableCell>
                                    {t.is_active ? <Badge variant="outline">Faol</Badge> : <Badge variant="secondary">Nofaol</Badge>}
                                </TableCell>
                                <TableCell className="text-right tabular-nums">{t.submissions_count}</TableCell>
                                <TableCell className="text-right">
                                    <Button size="icon" variant="ghost" onClick={() => setTaskDialog({ task: t })} aria-label="Tahrirlash">
                                        <Pencil className="size-4" />
                                    </Button>
                                    <ConfirmDelete
                                        url={`/tasks/${t.id}`}
                                        title="Topshiriqni o'chirasizmi?"
                                        description={`"${t.title}" butunlay o'chiriladi.`}
                                    />
                                </TableCell>
                            </TableRow>
                        ))}
                        {stage.tasks.length === 0 && (
                            <TableRow>
                                <TableCell colSpan={6} className="text-muted-foreground h-16 text-center">
                                    Bu bosqichda topshiriq yo'q
                                </TableCell>
                            </TableRow>
                        )}
                    </TableBody>
                </Table>
            </CardContent>
            {taskDialog && (
                <TaskDialog key={taskDialog.task?.id ?? 'new'} stage={stage} task={taskDialog.task} open onClose={() => setTaskDialog(null)} />
            )}
            {editStage && <StageEditDialog stage={stage} open onClose={() => setEditStage(false)} />}
        </Card>
    );
}

export default function StagesIndex({ stages }: { stages: StageItem[] }) {
    return (
        <AppLayout breadcrumbs={breadcrumbs}>
            <Head title="Bosqich va topshiriqlar" />
            <div className="flex flex-1 flex-col gap-4 p-4">
                <PageHeader
                    title="Bosqich va topshiriqlar"
                    description="Ishtirokchilar topshiriqlarni bosqichma-bosqich, tartib raqami bo'yicha oladi. Yopiq bosqich topshiriqlari botda berilmaydi; bosqich ochilganda kutayotganlarga avtomatik yuboriladi."
                />
                {stages.map((s) => (
                    <StageCard key={s.id} stage={s} />
                ))}
            </div>
        </AppLayout>
    );
}
