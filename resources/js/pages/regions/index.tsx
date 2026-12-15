import { ConfirmDelete } from '@/components/confirm-delete';
import InputError from '@/components/input-error';
import { PageHeader } from '@/components/page-header';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent } from '@/components/ui/card';
import { Checkbox } from '@/components/ui/checkbox';
import { Dialog, DialogContent, DialogFooter, DialogHeader, DialogTitle } from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '@/components/ui/select';
import { Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from '@/components/ui/table';
import AppLayout from '@/layouts/app-layout';
import { type BreadcrumbItem } from '@/types';
import { Head, useForm } from '@inertiajs/react';
import { Pencil, Plus } from 'lucide-react';
import { type FormEvent, useState } from 'react';

interface RegionRow {
    id: number;
    name: string;
    type: 'city' | 'district';
    position: number;
    is_active: boolean;
    participants_count: number;
}

const breadcrumbs: BreadcrumbItem[] = [{ title: 'Hududlar', href: '/regions' }];

function RegionDialog({ region, nextPosition, onClose }: { region: RegionRow | null; nextPosition: number; onClose: () => void }) {
    const form = useForm({
        name: region?.name ?? '',
        type: region?.type ?? 'district',
        position: region?.position ?? nextPosition,
        is_active: region?.is_active ?? true,
    });

    const submit = (e: FormEvent) => {
        e.preventDefault();
        const options = { preserveScroll: true, onSuccess: onClose };
        if (region) form.put(`/regions/${region.id}`, options);
        else form.post('/regions', options);
    };

    return (
        <Dialog open onOpenChange={(v) => !v && onClose()}>
            <DialogContent>
                <form onSubmit={submit} className="grid gap-4">
                    <DialogHeader>
                        <DialogTitle>{region ? 'Hududni tahrirlash' : 'Yangi hudud'}</DialogTitle>
                    </DialogHeader>
                    <div className="grid gap-2">
                        <Label htmlFor="region-name">Nomi</Label>
                        <Input
                            id="region-name"
                            value={form.data.name}
                            onChange={(e) => form.setData('name', e.target.value)}
                            placeholder="Masalan: Urgut tumani"
                        />
                        <InputError message={form.errors.name} />
                    </div>
                    <div className="grid grid-cols-2 gap-4">
                        <div className="grid gap-2">
                            <Label>Turi</Label>
                            <Select value={form.data.type} onValueChange={(v) => form.setData('type', v as RegionRow['type'])}>
                                <SelectTrigger>
                                    <SelectValue />
                                </SelectTrigger>
                                <SelectContent>
                                    <SelectItem value="city">Shahar</SelectItem>
                                    <SelectItem value="district">Tuman</SelectItem>
                                </SelectContent>
                            </Select>
                        </div>
                        <div className="grid gap-2">
                            <Label htmlFor="region-position">Tartib raqami</Label>
                            <Input
                                id="region-position"
                                type="number"
                                min={0}
                                value={form.data.position}
                                onChange={(e) => form.setData('position', Number(e.target.value))}
                            />
                        </div>
                    </div>
                    <label className="flex items-center gap-2 text-sm">
                        <Checkbox checked={form.data.is_active} onCheckedChange={(v) => form.setData('is_active', v === true)} />
                        Faol (botda ko'rinadi)
                    </label>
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

export default function RegionsIndex({ regions }: { regions: RegionRow[] }) {
    const [dialog, setDialog] = useState<{ region: RegionRow | null } | null>(null);
    const nextPosition = Math.max(0, ...regions.map((r) => r.position)) + 1;

    return (
        <AppLayout breadcrumbs={breadcrumbs}>
            <Head title="Hududlar" />
            <div className="flex flex-1 flex-col gap-4 p-4">
                <PageHeader
                    title="Hududlar"
                    description="Ro'yxatdan o'tishda botda tugmalar sifatida chiqadi: avval shaharlar, keyin tumanlar."
                    actions={
                        <Button onClick={() => setDialog({ region: null })}>
                            <Plus className="size-4" /> Hudud qo'shish
                        </Button>
                    }
                />
                <Card>
                    <CardContent className="p-0">
                        <Table>
                            <TableHeader>
                                <TableRow>
                                    <TableHead className="w-12">№</TableHead>
                                    <TableHead>Nomi</TableHead>
                                    <TableHead>Turi</TableHead>
                                    <TableHead>Holati</TableHead>
                                    <TableHead className="text-right">Ishtirokchilar</TableHead>
                                    <TableHead className="w-24" />
                                </TableRow>
                            </TableHeader>
                            <TableBody>
                                {regions.map((r) => (
                                    <TableRow key={r.id}>
                                        <TableCell className="text-muted-foreground">{r.position}</TableCell>
                                        <TableCell className="font-medium">{r.name}</TableCell>
                                        <TableCell>{r.type === 'city' ? 'Shahar' : 'Tuman'}</TableCell>
                                        <TableCell>
                                            {r.is_active ? <Badge variant="outline">Faol</Badge> : <Badge variant="secondary">Nofaol</Badge>}
                                        </TableCell>
                                        <TableCell className="text-right tabular-nums">{r.participants_count}</TableCell>
                                        <TableCell className="text-right">
                                            <Button size="icon" variant="ghost" onClick={() => setDialog({ region: r })} aria-label="Tahrirlash">
                                                <Pencil className="size-4" />
                                            </Button>
                                            <ConfirmDelete
                                                url={`/regions/${r.id}`}
                                                title="Hududni o'chirasizmi?"
                                                description={`"${r.name}" ro'yxatdan o'chiriladi.`}
                                            />
                                        </TableCell>
                                    </TableRow>
                                ))}
                            </TableBody>
                        </Table>
                    </CardContent>
                </Card>
            </div>
            {dialog && (
                <RegionDialog key={dialog.region?.id ?? 'new'} region={dialog.region} nextPosition={nextPosition} onClose={() => setDialog(null)} />
            )}
        </AppLayout>
    );
}
