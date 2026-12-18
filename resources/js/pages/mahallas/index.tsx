import { ConfirmDelete } from '@/components/confirm-delete';
import { EmptyRow } from '@/components/empty-row';
import { FilterSelect } from '@/components/filter-select';
import InputError from '@/components/input-error';
import { PageHeader } from '@/components/page-header';
import { PaginationLinks } from '@/components/pagination-links';
import { SearchInput } from '@/components/search-input';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent } from '@/components/ui/card';
import { Checkbox } from '@/components/ui/checkbox';
import { Dialog, DialogContent, DialogDescription, DialogFooter, DialogHeader, DialogTitle } from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '@/components/ui/select';
import { Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from '@/components/ui/table';
import AppLayout from '@/layouts/app-layout';
import { cleanQuery } from '@/lib/format';
import { type BreadcrumbItem, type Paginated } from '@/types';
import { Head, router, useForm } from '@inertiajs/react';
import { FileSpreadsheet, Pencil, Plus } from 'lucide-react';
import { type FormEvent, useState } from 'react';

interface MahallaRow {
    id: number;
    name: string;
    region_id: number;
    region: string;
    is_active: boolean;
    participants_count: number;
}

interface RegionOption {
    id: number;
    name: string;
    mahallas_count: number;
}

interface Filters {
    region: number | null;
    search: string | null;
}

const breadcrumbs: BreadcrumbItem[] = [{ title: 'Mahallalar', href: '/mahallas' }];

function MahallaDialog({
    mahalla,
    regions,
    defaultRegion,
    onClose,
}: {
    mahalla: MahallaRow | null;
    regions: RegionOption[];
    defaultRegion: number | null;
    onClose: () => void;
}) {
    const form = useForm({
        region_id: mahalla?.region_id ?? defaultRegion ?? regions[0]?.id ?? 0,
        name: mahalla?.name ?? '',
        is_active: mahalla?.is_active ?? true,
    });

    const submit = (e: FormEvent) => {
        e.preventDefault();
        const options = { preserveScroll: true, onSuccess: onClose };
        if (mahalla) form.put(`/mahallas/${mahalla.id}`, options);
        else form.post('/mahallas', options);
    };

    return (
        <Dialog open onOpenChange={(v) => !v && onClose()}>
            <DialogContent>
                <form onSubmit={submit} className="grid gap-4">
                    <DialogHeader>
                        <DialogTitle>{mahalla ? 'Mahallani tahrirlash' : 'Yangi mahalla'}</DialogTitle>
                    </DialogHeader>
                    <div className="grid gap-2">
                        <Label>Tuman / shahar</Label>
                        <Select value={String(form.data.region_id)} onValueChange={(v) => form.setData('region_id', Number(v))}>
                            <SelectTrigger>
                                <SelectValue />
                            </SelectTrigger>
                            <SelectContent>
                                {regions.map((r) => (
                                    <SelectItem key={r.id} value={String(r.id)}>
                                        {r.name}
                                    </SelectItem>
                                ))}
                            </SelectContent>
                        </Select>
                        <InputError message={form.errors.region_id} />
                    </div>
                    <div className="grid gap-2">
                        <Label htmlFor="mahalla-name">Mahalla nomi</Label>
                        <Input
                            id="mahalla-name"
                            value={form.data.name}
                            onChange={(e) => form.setData('name', e.target.value)}
                            placeholder="Masalan: Bog'ishamol"
                        />
                        <InputError message={form.errors.name} />
                    </div>
                    <label className="flex items-center gap-2 text-sm">
                        <Checkbox checked={form.data.is_active} onCheckedChange={(v) => form.setData('is_active', v === true)} />
                        Faol (botdagi ro'yxatda ko'rinadi)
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

function ImportDialog({ onClose }: { onClose: () => void }) {
    const form = useForm<{ file: File | null }>({ file: null });

    const submit = (e: FormEvent) => {
        e.preventDefault();
        form.post('/mahallas/import', { preserveScroll: true, forceFormData: true, onSuccess: onClose });
    };

    return (
        <Dialog open onOpenChange={(v) => !v && onClose()}>
            <DialogContent>
                <form onSubmit={submit} className="grid gap-4">
                    <DialogHeader>
                        <DialogTitle>Excel'dan yuklash</DialogTitle>
                        <DialogDescription>
                            .xlsx fayl, birinchi varaqda 2 ustun: <b>A</b> — tuman yoki shahar nomi (tizimdagidek), <b>B</b> — mahalla nomi. Mavjud
                            mahallalar takrorlanmaydi.
                        </DialogDescription>
                    </DialogHeader>
                    <div className="grid gap-2">
                        <Input type="file" accept=".xlsx" onChange={(e) => form.setData('file', e.target.files?.[0] ?? null)} />
                        <InputError message={form.errors.file} />
                    </div>
                    <DialogFooter>
                        <Button type="button" variant="outline" onClick={onClose}>
                            Bekor qilish
                        </Button>
                        <Button type="submit" disabled={form.processing || !form.data.file}>
                            Yuklash
                        </Button>
                    </DialogFooter>
                </form>
            </DialogContent>
        </Dialog>
    );
}

export default function MahallasIndex({
    mahallas,
    regions,
    filters,
}: {
    mahallas: Paginated<MahallaRow>;
    regions: RegionOption[];
    filters: Filters;
}) {
    const [dialog, setDialog] = useState<{ mahalla: MahallaRow | null } | null>(null);
    const [importing, setImporting] = useState(false);
    const total = regions.reduce((sum, r) => sum + r.mahallas_count, 0);

    const apply = (patch: Partial<Filters>) =>
        router.get('/mahallas', cleanQuery({ ...filters, ...patch }), { preserveState: true, preserveScroll: true });

    return (
        <AppLayout breadcrumbs={breadcrumbs}>
            <Head title="Mahallalar" />
            <div className="flex flex-1 flex-col gap-4 p-4">
                <PageHeader
                    title="Mahallalar"
                    description={`Botda hudud tanlangandan keyin ro'yxat sifatida chiqadi. Jami: ${total} ta.`}
                    actions={
                        <div className="flex gap-2">
                            <Button variant="outline" onClick={() => setImporting(true)}>
                                <FileSpreadsheet className="size-4" /> Excel'dan yuklash
                            </Button>
                            <Button onClick={() => setDialog({ mahalla: null })}>
                                <Plus className="size-4" /> Mahalla qo'shish
                            </Button>
                        </div>
                    }
                />
                <div className="flex flex-wrap items-center gap-2">
                    <SearchInput value={filters.search} onSearch={(search) => apply({ search })} placeholder="Mahalla nomi bo'yicha qidirish" />
                    <FilterSelect
                        value={filters.region}
                        onChange={(v) => apply({ region: v ? Number(v) : null })}
                        allLabel="Barcha hududlar"
                        options={regions.map((r) => ({ value: r.id, label: `${r.name} (${r.mahallas_count})` }))}
                        className="w-64"
                    />
                </div>
                <Card>
                    <CardContent className="p-0">
                        <Table>
                            <TableHeader>
                                <TableRow>
                                    <TableHead>Mahalla</TableHead>
                                    <TableHead>Tuman / shahar</TableHead>
                                    <TableHead>Holati</TableHead>
                                    <TableHead className="text-right">Ishtirokchilar</TableHead>
                                    <TableHead className="w-24" />
                                </TableRow>
                            </TableHeader>
                            <TableBody>
                                {mahallas.data.length === 0 && <EmptyRow colSpan={5}>Mahalla topilmadi.</EmptyRow>}
                                {mahallas.data.map((m) => (
                                    <TableRow key={m.id}>
                                        <TableCell className="font-medium">{m.name}</TableCell>
                                        <TableCell className="text-muted-foreground">{m.region}</TableCell>
                                        <TableCell>
                                            {m.is_active ? <Badge variant="outline">Faol</Badge> : <Badge variant="secondary">Nofaol</Badge>}
                                        </TableCell>
                                        <TableCell className="text-right tabular-nums">{m.participants_count}</TableCell>
                                        <TableCell className="text-right">
                                            <Button size="icon" variant="ghost" onClick={() => setDialog({ mahalla: m })} aria-label="Tahrirlash">
                                                <Pencil className="size-4" />
                                            </Button>
                                            <ConfirmDelete
                                                url={`/mahallas/${m.id}`}
                                                title="Mahallani o'chirasizmi?"
                                                description={`"${m.name}" ro'yxatdan o'chiriladi.`}
                                            />
                                        </TableCell>
                                    </TableRow>
                                ))}
                            </TableBody>
                        </Table>
                    </CardContent>
                </Card>
                <PaginationLinks page={mahallas} />
            </div>
            {dialog && (
                <MahallaDialog
                    key={dialog.mahalla?.id ?? 'new'}
                    mahalla={dialog.mahalla}
                    regions={regions}
                    defaultRegion={filters.region}
                    onClose={() => setDialog(null)}
                />
            )}
            {importing && <ImportDialog onClose={() => setImporting(false)} />}
        </AppLayout>
    );
}
