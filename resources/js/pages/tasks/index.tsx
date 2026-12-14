import { ConfirmDelete } from '@/components/confirm-delete';
import InputError from '@/components/input-error';
import { PageHeader } from '@/components/page-header';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent } from '@/components/ui/card';
import { Dialog, DialogContent, DialogDescription, DialogFooter, DialogHeader, DialogTitle } from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '@/components/ui/select';
import { Switch } from '@/components/ui/switch';
import { Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from '@/components/ui/table';
import { Textarea } from '@/components/ui/textarea';
import AppLayout from '@/layouts/app-layout';
import { type BreadcrumbItem, type Sport, type Task } from '@/types';
import { Head, Link, router, useForm } from '@inertiajs/react';
import { Pencil, Plus } from 'lucide-react';
import { type FormEvent, useState } from 'react';

const breadcrumbs: BreadcrumbItem[] = [{ title: 'Topshiriqlar', href: '/tasks' }];

interface Props {
    tasks: Task[];
    sports: Pick<Sport, 'id' | 'name' | 'is_active'>[];
    filters: { sport: number | null };
}

type TaskForm = { sport_id: string; title: string; description: string; position: number; is_active: boolean };

const ALL = 'all';

export default function TasksIndex({ tasks, sports, filters }: Props) {
    const [open, setOpen] = useState(false);
    const [editing, setEditing] = useState<Task | null>(null);
    const form = useForm<TaskForm>({ sport_id: '', title: '', description: '', position: 0, is_active: true });

    const filterBySport = (value: string) => {
        router.get('/tasks', value === ALL ? {} : { sport: value }, { preserveState: true, replace: true });
    };

    const openCreate = () => {
        const sportId = filters.sport ?? sports[0]?.id;
        setEditing(null);
        form.clearErrors();
        form.setData({
            sport_id: sportId ? String(sportId) : '',
            title: '',
            description: '',
            position: tasks.filter((t) => t.sport_id === sportId).length,
            is_active: true,
        });
        setOpen(true);
    };

    const openEdit = (task: Task) => {
        setEditing(task);
        form.clearErrors();
        form.setData({
            sport_id: String(task.sport_id),
            title: task.title,
            description: task.description,
            position: task.position,
            is_active: task.is_active,
        });
        setOpen(true);
    };

    const submit = (e: FormEvent) => {
        e.preventDefault();
        const options = { preserveScroll: true, onSuccess: () => setOpen(false) };
        if (editing) form.put(`/tasks/${editing.id}`, options);
        else form.post('/tasks', options);
    };

    return (
        <AppLayout breadcrumbs={breadcrumbs}>
            <Head title="Topshiriqlar" />
            <div className="flex flex-1 flex-col gap-4 p-4">
                <PageHeader
                    title="Topshiriqlar"
                    description="Foydalanuvchiga tanlagan sport turi bo'yicha tartib raqami asosida ketma-ket yuboriladi."
                    actions={
                        <>
                            <Select value={filters.sport ? String(filters.sport) : ALL} onValueChange={filterBySport}>
                                <SelectTrigger className="w-48">
                                    <SelectValue />
                                </SelectTrigger>
                                <SelectContent>
                                    <SelectItem value={ALL}>Barcha sport turlari</SelectItem>
                                    {sports.map((s) => (
                                        <SelectItem key={s.id} value={String(s.id)}>
                                            {s.name}
                                        </SelectItem>
                                    ))}
                                </SelectContent>
                            </Select>
                            <Button onClick={openCreate} disabled={sports.length === 0}>
                                <Plus /> Topshiriq yuklash
                            </Button>
                        </>
                    }
                />

                {sports.length === 0 && (
                    <p className="text-muted-foreground text-sm">
                        Avval{' '}
                        <Link href="/sports" className="underline">
                            sport turi
                        </Link>{' '}
                        qo'shing.
                    </p>
                )}

                <Card className="py-0">
                    <CardContent className="p-0">
                        <Table>
                            <TableHeader>
                                <TableRow>
                                    <TableHead className="w-16">Tartib</TableHead>
                                    <TableHead>Topshiriq</TableHead>
                                    <TableHead>Sport turi</TableHead>
                                    <TableHead>Holati</TableHead>
                                    <TableHead className="text-right">Videolar</TableHead>
                                    <TableHead className="w-24" />
                                </TableRow>
                            </TableHeader>
                            <TableBody>
                                {tasks.map((task) => (
                                    <TableRow key={task.id}>
                                        <TableCell className="text-muted-foreground">{task.position}</TableCell>
                                        <TableCell className="max-w-md">
                                            <div className="font-medium">{task.title}</div>
                                            <div className="text-muted-foreground line-clamp-2 text-xs whitespace-pre-line">{task.description}</div>
                                        </TableCell>
                                        <TableCell>{task.sport?.name}</TableCell>
                                        <TableCell>{task.is_active ? <Badge>Faol</Badge> : <Badge variant="secondary">Nofaol</Badge>}</TableCell>
                                        <TableCell className="text-right">
                                            <Link href={`/submissions?task=${task.id}`} className="hover:underline">
                                                {task.submissions_count}
                                            </Link>
                                        </TableCell>
                                        <TableCell className="text-right whitespace-nowrap">
                                            <Button size="icon" variant="ghost" aria-label="Tahrirlash" onClick={() => openEdit(task)}>
                                                <Pencil className="size-4" />
                                            </Button>
                                            <ConfirmDelete
                                                url={`/tasks/${task.id}`}
                                                title={`«${task.title}» o'chirilsinmi?`}
                                                description="Video yuborilgan topshiriqni o'chirib bo'lmaydi — uni nofaol qiling."
                                            />
                                        </TableCell>
                                    </TableRow>
                                ))}
                                {tasks.length === 0 && (
                                    <TableRow>
                                        <TableCell colSpan={6} className="text-muted-foreground h-24 text-center">
                                            Topshiriqlar yo'q
                                        </TableCell>
                                    </TableRow>
                                )}
                            </TableBody>
                        </Table>
                    </CardContent>
                </Card>
            </div>

            <Dialog open={open} onOpenChange={setOpen}>
                <DialogContent className="sm:max-w-xl">
                    <form onSubmit={submit} className="grid gap-4">
                        <DialogHeader>
                            <DialogTitle>{editing ? 'Topshiriqni tahrirlash' : 'Yangi topshiriq'}</DialogTitle>
                            {!editing && (
                                <DialogDescription>
                                    Faol topshiriq barcha topshiriqlarni bajarib kutib turgan ishtirokchilarga darhol yuboriladi.
                                </DialogDescription>
                            )}
                        </DialogHeader>

                        <div className="grid gap-4 sm:grid-cols-3">
                            <div className="grid gap-2 sm:col-span-2">
                                <Label>Sport turi</Label>
                                <Select value={form.data.sport_id} onValueChange={(v) => form.setData('sport_id', v)}>
                                    <SelectTrigger>
                                        <SelectValue placeholder="Tanlang" />
                                    </SelectTrigger>
                                    <SelectContent>
                                        {sports.map((s) => (
                                            <SelectItem key={s.id} value={String(s.id)}>
                                                {s.name}
                                                {!s.is_active && ' (nofaol)'}
                                            </SelectItem>
                                        ))}
                                    </SelectContent>
                                </Select>
                                <InputError message={form.errors.sport_id} />
                            </div>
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
                        </div>

                        <div className="grid gap-2">
                            <Label htmlFor="title">Sarlavha</Label>
                            <Input
                                id="title"
                                value={form.data.title}
                                onChange={(e) => form.setData('title', e.target.value)}
                                placeholder="11 metrlik jarima zarbasi"
                            />
                            <InputError message={form.errors.title} />
                        </div>

                        <div className="grid gap-2">
                            <Label htmlFor="description">Topshiriq matni</Label>
                            <Textarea
                                id="description"
                                rows={6}
                                value={form.data.description}
                                onChange={(e) => form.setData('description', e.target.value)}
                                placeholder="11 metrlik nuqtadan jarima zarbasini teping va videoga oling."
                            />
                            <p className="text-muted-foreground text-xs">{form.data.description.length} / 3500</p>
                            <InputError message={form.errors.description} />
                        </div>

                        <div className="flex items-center gap-3">
                            <Switch id="is_active" checked={form.data.is_active} onCheckedChange={(v) => form.setData('is_active', v)} />
                            <Label htmlFor="is_active">Faol (botda yuboriladi)</Label>
                        </div>

                        <DialogFooter>
                            <Button type="button" variant="outline" onClick={() => setOpen(false)}>
                                Bekor qilish
                            </Button>
                            <Button type="submit" disabled={form.processing}>
                                Saqlash
                            </Button>
                        </DialogFooter>
                    </form>
                </DialogContent>
            </Dialog>
        </AppLayout>
    );
}
