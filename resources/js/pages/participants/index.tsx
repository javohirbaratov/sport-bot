import { EmptyRow } from '@/components/empty-row';
import { FilterSelect } from '@/components/filter-select';
import { PageHeader } from '@/components/page-header';
import { PaginationLinks } from '@/components/pagination-links';
import { PersonalHidden } from '@/components/personal-hidden';
import { SearchInput } from '@/components/search-input';
import { Button } from '@/components/ui/button';
import { Card, CardContent } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from '@/components/ui/table';
import AppLayout from '@/layouts/app-layout';
import { cleanQuery, formatDate, formatScore } from '@/lib/format';
import { type BreadcrumbItem, type Option, type Paginated, type ParticipantRow } from '@/types';
import { Head, Link, router } from '@inertiajs/react';
import { FileSpreadsheet, FileText } from 'lucide-react';
import { useState } from 'react';

type YesNo = 'yes' | 'no' | null;

interface Filters {
    region: number | null;
    mahalla: number | null;
    age_group: number | null;
    gender: 'male' | 'female' | null;
    club: YesNo;
    disability: YesNo;
    school: string | null;
    grade: number | null;
    search: string | null;
    sort: 'score' | 'newest' | 'id';
}

interface Props {
    participants: Paginated<ParticipantRow>;
    regions: Option[];
    mahallas: Option[];
    ageGroups: { value: number; label: string }[];
    filters: Filters;
    canSeePersonal: boolean;
}

const breadcrumbs: BreadcrumbItem[] = [{ title: 'Ishtirokchilar va reyting', href: '/participants' }];

const yesNo = [
    { value: 'yes', label: 'Ha' },
    { value: 'no', label: "Yo'q" },
];

export default function ParticipantsIndex({ participants, regions, mahallas, ageGroups, filters, canSeePersonal }: Props) {
    const [school, setSchool] = useState(filters.school ?? '');

    const query = (patch: Partial<Filters>) => cleanQuery({ ...filters, ...patch });
    const apply = (patch: Partial<Filters>) => router.get('/participants', query(patch), { preserveState: true, preserveScroll: true });
    const exportUrl = (kind: 'excel' | 'pdf') =>
        `/participants/export/${kind}?${new URLSearchParams(query({}) as Record<string, string>).toString()}`;

    const rankOffset = (participants.from ?? 1) - 1;

    return (
        <AppLayout breadcrumbs={breadcrumbs}>
            <Head title="Ishtirokchilar" />
            <div className="flex flex-1 flex-col gap-4 p-4">
                <PageHeader
                    title="Ishtirokchilar va reyting"
                    description={
                        canSeePersonal
                            ? "Ro'yxatdan to'liq o'tgan o'quvchilar. Siz bosh admin sifatida shaxsiy ma'lumotlarni ko'rasiz."
                            : "Ro'yxatdan to'liq o'tgan o'quvchilar. Shaxsiy ma'lumotlar faqat bosh adminga ko'rinadi."
                    }
                    actions={
                        <>
                            <Button asChild variant="outline">
                                <a href={exportUrl('excel')}>
                                    <FileSpreadsheet className="size-4" /> Excel
                                </a>
                            </Button>
                            <Button asChild variant="outline">
                                <a href={exportUrl('pdf')}>
                                    <FileText className="size-4" /> PDF (TOP-100)
                                </a>
                            </Button>
                        </>
                    }
                />

                <div className="flex flex-wrap items-center gap-2">
                    <SearchInput
                        value={filters.search}
                        onSearch={(search) => apply({ search })}
                        placeholder={canSeePersonal ? 'ID, F.I.Sh. yoki telefon' : 'ID raqam, masalan 10001'}
                    />
                    <FilterSelect
                        value={filters.region}
                        onChange={(v) => apply({ region: v ? Number(v) : null, mahalla: null })}
                        allLabel="Barcha hududlar"
                        options={regions.map((r) => ({ value: r.id, label: r.name }))}
                        className="w-52"
                    />
                    {filters.region && (
                        <FilterSelect
                            value={filters.mahalla}
                            onChange={(v) => apply({ mahalla: v ? Number(v) : null })}
                            allLabel="Barcha mahallalar"
                            options={mahallas.map((m) => ({ value: m.id, label: m.name }))}
                            className="w-52"
                        />
                    )}
                    <FilterSelect
                        value={filters.age_group}
                        onChange={(v) => apply({ age_group: v ? Number(v) : null })}
                        allLabel="Barcha yosh guruhlari"
                        options={ageGroups}
                        className="w-52"
                    />
                    <FilterSelect
                        value={filters.gender}
                        onChange={(v) => apply({ gender: v as Filters['gender'] })}
                        allLabel="Jinsi: hammasi"
                        options={[
                            { value: 'male', label: "O'g'il bolalar" },
                            { value: 'female', label: 'Qiz bolalar' },
                        ]}
                        className="w-40"
                    />
                    <FilterSelect
                        value={filters.club}
                        onChange={(v) => apply({ club: v as YesNo })}
                        allLabel="To'garak: hammasi"
                        options={yesNo.map((o) => ({ ...o, label: `To'garakka boradi: ${o.label}` }))}
                        className="w-52"
                    />
                    {canSeePersonal && (
                        <FilterSelect
                            value={filters.disability}
                            onChange={(v) => apply({ disability: v as YesNo })}
                            allLabel="Nogironlik: hammasi"
                            options={yesNo.map((o) => ({ ...o, label: `Nogironlik: ${o.label}` }))}
                            className="w-44"
                        />
                    )}
                    <form
                        onSubmit={(e) => {
                            e.preventDefault();
                            apply({ school: school.trim() || null });
                        }}
                    >
                        <Input
                            value={school}
                            onChange={(e) => setSchool(e.target.value)}
                            onBlur={() => school.trim() !== (filters.school ?? '') && apply({ school: school.trim() || null })}
                            placeholder="Maktab №"
                            className="w-28"
                        />
                    </form>
                    <FilterSelect
                        value={filters.grade}
                        onChange={(v) => apply({ grade: v ? Number(v) : null })}
                        allLabel="Barcha sinflar"
                        options={Array.from({ length: 9 }, (_, i) => ({ value: i + 1, label: `${i + 1}-sinf` }))}
                        className="w-36"
                    />
                    <FilterSelect
                        value={filters.sort}
                        onChange={(v) => apply({ sort: (v ?? 'score') as Filters['sort'] })}
                        allLabel="TOP reyting"
                        options={[
                            { value: 'newest', label: 'Eng yangilari' },
                            { value: 'id', label: 'ID bo‘yicha' },
                        ]}
                        className="w-40"
                    />
                    {(filters.region ||
                        filters.age_group ||
                        filters.gender ||
                        filters.club ||
                        filters.disability ||
                        filters.school ||
                        filters.grade ||
                        filters.search) && (
                        <Button variant="ghost" onClick={() => router.get('/participants')}>
                            Tozalash
                        </Button>
                    )}
                </div>

                <Card>
                    <CardContent className="p-0">
                        <Table>
                            <TableHeader>
                                <TableRow>
                                    {filters.sort === 'score' && <TableHead className="w-12">O'rin</TableHead>}
                                    <TableHead>ID</TableHead>
                                    <TableHead>F.I.Sh.</TableHead>
                                    <TableHead>Yil</TableHead>
                                    <TableHead>Jinsi</TableHead>
                                    <TableHead>Hudud / mahalla</TableHead>
                                    <TableHead>Maktab</TableHead>
                                    <TableHead>Sinf</TableHead>
                                    <TableHead>Telefon</TableHead>
                                    <TableHead className="text-right">Videolar</TableHead>
                                    <TableHead className="text-right">Jami ball</TableHead>
                                    <TableHead>Ro'yxatdan o'tgan</TableHead>
                                </TableRow>
                            </TableHeader>
                            <TableBody>
                                {participants.data.map((p, i) => (
                                    <TableRow key={p.id} className="cursor-pointer" onClick={() => router.visit(`/participants/${p.id}`)}>
                                        {filters.sort === 'score' && <TableCell className="text-muted-foreground">{rankOffset + i + 1}</TableCell>}
                                        <TableCell>
                                            <Link href={`/participants/${p.id}`} className="font-mono font-medium hover:underline">
                                                {p.display_id}
                                            </Link>
                                        </TableCell>
                                        <TableCell>{canSeePersonal ? p.full_name : <PersonalHidden />}</TableCell>
                                        <TableCell>{p.birth_year ?? '—'}</TableCell>
                                        <TableCell>{p.gender === 'male' ? "O'g'il" : p.gender === 'female' ? 'Qiz' : '—'}</TableCell>
                                        <TableCell>
                                            <div>{p.region ?? '—'}</div>
                                            {p.mahalla && <div className="text-muted-foreground text-xs">{p.mahalla}</div>}
                                        </TableCell>
                                        <TableCell>{p.school ?? '—'}</TableCell>
                                        <TableCell>
                                            <div>{p.grade ?? '—'}</div>
                                            {p.age_group && <div className="text-muted-foreground text-xs">{p.age_group}-guruh</div>}
                                        </TableCell>
                                        <TableCell className="whitespace-nowrap">{canSeePersonal ? p.phone : <PersonalHidden />}</TableCell>
                                        <TableCell className="text-right tabular-nums">{p.submissions_count ?? 0}</TableCell>
                                        <TableCell className="text-right font-semibold tabular-nums">{formatScore(p.total_score)}</TableCell>
                                        <TableCell className="text-muted-foreground">{formatDate(p.registered_at)}</TableCell>
                                    </TableRow>
                                ))}
                                {participants.data.length === 0 && <EmptyRow colSpan={12}>Ishtirokchi topilmadi</EmptyRow>}
                            </TableBody>
                        </Table>
                    </CardContent>
                </Card>

                <PaginationLinks page={participants} />
            </div>
        </AppLayout>
    );
}
