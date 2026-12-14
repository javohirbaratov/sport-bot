import { ConfirmDelete } from '@/components/confirm-delete';
import InputError from '@/components/input-error';
import { PageHeader } from '@/components/page-header';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent } from '@/components/ui/card';
import { Dialog, DialogContent, DialogFooter, DialogHeader, DialogTitle } from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Switch } from '@/components/ui/switch';
import { Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from '@/components/ui/table';
import AppLayout from '@/layouts/app-layout';
import { type BreadcrumbItem, type Sport } from '@/types';
import { Head, Link, useForm } from '@inertiajs/react';
import { Pencil, Plus } from 'lucide-react';
import { type FormEvent, useState } from 'react';

const breadcrumbs: BreadcrumbItem[] = [{ title: 'Sport turlari', href: '/sports' }];

type SportForm = { name: string; is_active: boolean; position: number };

export default function SportsIndex({ sports }: { sports: Sport[] }) {
    const [open, setOpen] = useState(false);
    const [editing, setEditing] = useState<Sport | null>(null);
    const form = useForm<SportForm>({ name: '', is_active: true, position: 0 });

    const openCreate = () => {
        setEditing(null);
        form.clearErrors();
        form.setData({ name: '', is_active: true, position: sports.length });
        setOpen(true);
    };

    const openEdit = (sport: Sport) => {
        setEditing(sport);
        form.clearErrors();
        form.setData({ name: sport.name, is_active: sport.is_active, position: sport.position });
        setOpen(true);
    };

    const submit = (e: FormEvent) => {
        e.preventDefault();
        const options = { preserveScroll: true, onSuccess: () => setOpen(false) };
        if (editing) form.put(`/sports/${editing.id}`, options);
        else form.post('/sports', options);
    };

    return (
        <AppLayout breadcrumbs={breadcrumbs}>
            <Head title="Sport turlari" />
            <div className="flex flex-1 flex-col gap-4 p-4">
                <PageHeader
                    title="Sport turlari"
                    description="Botda foydalanuvchiga tanlash uchun ko'rsatiladigan ro'yxat. Nofaol sport turi botda ko'rinmaydi."
                    actions={
                        <Button onClick={openCreate}>
                            <Plus /> Sport turi qo'shish
                        </Button>
                    }
                />

                <Card className="py-0">
                    <CardContent className="p-0">
                        <Table>
                            <TableHeader>
                                <TableRow>
                                    <TableHead className="w-16">Tartib</TableHead>
                                    <TableHead>Nomi</TableHead>
                                    <TableHead>Holati</TableHead>
                                    <TableHead className="text-right">Topshiriqlar</TableHead>
                                    <TableHead className="text-right">Ishtirokchilar</TableHead>
                                    <TableHead className="w-24" />
                                </TableRow>
                            </TableHeader>
                            <TableBody>
                                {sports.map((sport) => (
                                    <TableRow key={sport.id}>
                                        <TableCell className="text-muted-foreground">{sport.position}</TableCell>
                                        <TableCell className="font-medium">{sport.name}</TableCell>
                                        <TableCell>{sport.is_active ? <Badge>Faol</Badge> : <Badge variant="secondary">Nofaol</Badge>}</TableCell>
                                        <TableCell className="text-right">
                                            <Link href={`/tasks?sport=${sport.id}`} className="hover:underline">
                                                {sport.tasks_count}
                                            </Link>
                                        </TableCell>
                                        <TableCell className="text-right">
                                            <Link href={`/participants?sport=${sport.id}`} className="hover:underline">
                                                {sport.participants_count}
                                            </Link>
                                        </TableCell>
                                        <TableCell className="text-right">
                                            <Button size="icon" variant="ghost" aria-label="Tahrirlash" onClick={() => openEdit(sport)}>
                                                <Pencil className="size-4" />
                                            </Button>
                                            <ConfirmDelete
                                                url={`/sports/${sport.id}`}
                                                title={`«${sport.name}» o'chirilsinmi?`}
                                                description="Topshiriq yoki ishtirokchisi bor sport turini o'chirib bo'lmaydi — uni nofaol qiling."
                                            />
                                        </TableCell>
                                    </TableRow>
                                ))}
                                {sports.length === 0 && (
                                    <TableRow>
                                        <TableCell colSpan={6} className="text-muted-foreground h-24 text-center">
                                            Hali sport turi qo'shilmagan
                                        </TableCell>
                                    </TableRow>
                                )}
                            </TableBody>
                        </Table>
                    </CardContent>
                </Card>
            </div>

            <Dialog open={open} onOpenChange={setOpen}>
                <DialogContent>
                    <form onSubmit={submit} className="grid gap-4">
                        <DialogHeader>
                            <DialogTitle>{editing ? 'Sport turini tahrirlash' : 'Yangi sport turi'}</DialogTitle>
                        </DialogHeader>

                        <div className="grid gap-2">
                            <Label htmlFor="name">Nomi</Label>
                            <Input
                                id="name"
                                value={form.data.name}
                                onChange={(e) => form.setData('name', e.target.value)}
                                autoFocus
                                placeholder="Futbol"
                            />
                            <InputError message={form.errors.name} />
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
                            <p className="text-muted-foreground text-xs">Botdagi tugmalar shu tartibda chiqadi (kichigi birinchi).</p>
                            <InputError message={form.errors.position} />
                        </div>

                        <div className="flex items-center gap-3">
                            <Switch id="is_active" checked={form.data.is_active} onCheckedChange={(v) => form.setData('is_active', v)} />
                            <Label htmlFor="is_active">Faol (botda ko'rinadi)</Label>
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
