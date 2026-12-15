import InputError from '@/components/input-error';
import { PageHeader } from '@/components/page-header';
import { PaginationLinks } from '@/components/pagination-links';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent } from '@/components/ui/card';
import { Textarea } from '@/components/ui/textarea';
import { ToggleGroup, ToggleGroupItem } from '@/components/ui/toggle-group';
import AppLayout from '@/layouts/app-layout';
import { cleanQuery, formatDateTime } from '@/lib/format';
import { type AppealRow, type BreadcrumbItem, type Paginated } from '@/types';
import { Head, Link, router, useForm } from '@inertiajs/react';
import { type FormEvent, useState } from 'react';

type StatusFilter = 'new' | 'answered' | 'closed' | 'overdue' | null;

const breadcrumbs: BreadcrumbItem[] = [{ title: 'Apellyatsiyalar', href: '/appeals' }];

const statusBadge: Record<AppealRow['status'], { label: string; variant: 'default' | 'secondary' | 'outline' }> = {
    new: { label: 'Yangi', variant: 'default' },
    answered: { label: 'Javob berilgan', variant: 'outline' },
    closed: { label: 'Yopilgan', variant: 'secondary' },
};

function AppealCard({ appeal: a }: { appeal: AppealRow }) {
    const [answering, setAnswering] = useState(false);
    const form = useForm({ answer: '' });

    const submit = (e: FormEvent) => {
        e.preventDefault();
        form.post(`/appeals/${a.id}/answer`, { preserveScroll: true, onSuccess: () => setAnswering(false) });
    };

    return (
        <Card className={a.overdue ? 'border-destructive' : undefined}>
            <CardContent className="grid gap-3 p-4">
                <div className="flex flex-wrap items-center justify-between gap-2">
                    <div className="flex items-center gap-2">
                        <Link href={`/participants/${a.participant.id}`} className="font-mono font-medium hover:underline">
                            {a.participant.display_id}
                        </Link>
                        <Badge variant={statusBadge[a.status].variant}>{statusBadge[a.status].label}</Badge>
                        {a.overdue && <Badge variant="destructive">Muddati o'tgan</Badge>}
                    </div>
                    <div className="text-muted-foreground text-xs">
                        Kelgan: {formatDateTime(a.created_at)} · Muddat:{' '}
                        <span className={a.overdue ? 'text-destructive font-semibold' : ''}>{formatDateTime(a.due_at)}</span>
                    </div>
                </div>

                <p className="text-sm whitespace-pre-wrap">{a.message}</p>

                {a.answer && (
                    <div className="bg-muted rounded-md p-3 text-sm">
                        <div className="text-muted-foreground mb-1 text-xs">
                            Javob · {a.answered_by ?? '—'} · {formatDateTime(a.answered_at)}
                        </div>
                        <p className="whitespace-pre-wrap">{a.answer}</p>
                    </div>
                )}

                {answering ? (
                    <form onSubmit={submit} className="grid gap-2">
                        <Textarea
                            rows={4}
                            value={form.data.answer}
                            onChange={(e) => form.setData('answer', e.target.value)}
                            placeholder="Javob matni — ishtirokchiga botda yuboriladi"
                            autoFocus
                        />
                        <InputError message={form.errors.answer} />
                        <div className="flex gap-2">
                            <Button type="submit" size="sm" disabled={form.processing}>
                                Yuborish
                            </Button>
                            <Button type="button" size="sm" variant="ghost" onClick={() => setAnswering(false)}>
                                Bekor qilish
                            </Button>
                        </div>
                    </form>
                ) : (
                    a.status !== 'closed' && (
                        <div className="flex gap-2">
                            <Button size="sm" onClick={() => setAnswering(true)}>
                                {a.answer ? "Qo'shimcha javob" : 'Javob yozish'}
                            </Button>
                            <Button size="sm" variant="outline" onClick={() => router.post(`/appeals/${a.id}/close`, {}, { preserveScroll: true })}>
                                Yopish
                            </Button>
                        </div>
                    )
                )}
            </CardContent>
        </Card>
    );
}

export default function AppealsIndex({
    appeals,
    filters,
    counts,
}: {
    appeals: Paginated<AppealRow>;
    filters: { status: StatusFilter };
    counts: { new: number; overdue: number };
}) {
    return (
        <AppLayout breadcrumbs={breadcrumbs}>
            <Head title="Apellyatsiyalar" />
            <div className="flex flex-1 flex-col gap-4 p-4">
                <PageHeader
                    title="Apellyatsiyalar"
                    description="Murojaatlar 3 ish kuni ichida ko'rib chiqilishi kerak. Muddati o'tganlari qizil bilan belgilanadi."
                />

                <ToggleGroup
                    type="single"
                    variant="outline"
                    value={filters.status ?? 'all'}
                    onValueChange={(v) => router.get('/appeals', cleanQuery({ status: v || 'all' }), { preserveState: true })}
                    className="justify-start"
                >
                    <ToggleGroupItem value="all">Hammasi</ToggleGroupItem>
                    <ToggleGroupItem value="new">Yangi ({counts.new})</ToggleGroupItem>
                    <ToggleGroupItem value="overdue">Muddati o'tgan ({counts.overdue})</ToggleGroupItem>
                    <ToggleGroupItem value="answered">Javob berilgan</ToggleGroupItem>
                    <ToggleGroupItem value="closed">Yopilgan</ToggleGroupItem>
                </ToggleGroup>

                {appeals.data.map((a) => (
                    <AppealCard key={a.id} appeal={a} />
                ))}
                {appeals.data.length === 0 && <p className="text-muted-foreground py-12 text-center text-sm">Murojaat yo'q</p>}

                <PaginationLinks page={appeals} />
            </div>
        </AppLayout>
    );
}
