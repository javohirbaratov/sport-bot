import { PageHeader } from '@/components/page-header';
import { PersonalHidden } from '@/components/personal-hidden';
import { Badge } from '@/components/ui/badge';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from '@/components/ui/table';
import AppLayout from '@/layouts/app-layout';
import { formatDateTime, formatScore, statusVariant } from '@/lib/format';
import { type AppealRow, type BreadcrumbItem, type ParticipantProfile, type SubmissionRow } from '@/types';
import { Head, Link } from '@inertiajs/react';

interface Props {
    participant: ParticipantProfile;
    submissions: SubmissionRow[];
    appeals: AppealRow[];
}

function Field({ label, value, personal }: { label: string; value: React.ReactNode; personal?: boolean }) {
    return (
        <div>
            <dt className="text-muted-foreground text-xs">{label}</dt>
            <dd className="font-medium">{personal ? <PersonalHidden /> : (value ?? '—')}</dd>
        </div>
    );
}

export default function ParticipantShow({ participant: p, submissions, appeals }: Props) {
    const hidden = p.last_name === null && p.full_name === null;
    const breadcrumbs: BreadcrumbItem[] = [
        { title: 'Ishtirokchilar', href: '/participants' },
        { title: p.display_id, href: `/participants/${p.id}` },
    ];

    return (
        <AppLayout breadcrumbs={breadcrumbs}>
            <Head title={p.display_id} />
            <div className="flex flex-1 flex-col gap-4 p-4">
                <PageHeader title={`Ishtirokchi ${p.display_id}`} description={`Jami ball: ${formatScore(p.total_score)}`} />

                <Card>
                    <CardHeader>
                        <CardTitle>Anketa</CardTitle>
                    </CardHeader>
                    <CardContent className="flex flex-col gap-6 md:flex-row">
                        {p.has_photo && (
                            <a href={`/participants/${p.id}/photo`} target="_blank" rel="noreferrer" className="shrink-0">
                                <img
                                    src={`/participants/${p.id}/photo`}
                                    alt="O'quvchi rasmi"
                                    className="bg-muted size-36 rounded-lg border object-cover"
                                />
                            </a>
                        )}
                        <dl className="grid flex-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
                            <Field label="Familiya" value={p.last_name} personal={hidden} />
                            <Field label="Ism" value={p.first_name} personal={hidden} />
                            <Field label="Otasining ismi" value={p.patronymic} personal={hidden} />
                            <Field label="Tug'ilgan yil" value={p.birth_year} />
                            <Field label="Jinsi" value={p.gender_label} />
                            <Field label="Tuman / shahar" value={p.region} />
                            <Field label="Mahalla" value={p.mahalla} />
                            <Field label="Manzil (ko'cha, uy)" value={p.address} personal={hidden} />
                            <Field label="Maktab" value={p.school} />
                            <Field label="Sinf" value={p.grade ? `${p.grade}-sinf` : null} />
                            <Field label="Yosh guruhi" value={p.age_group_label} />
                            <Field
                                label="Futbol to'garagi / maktabi"
                                value={p.attends_football_club === null ? null : p.attends_football_club ? p.football_club || 'Ha' : "Yo'q"}
                            />
                            <Field
                                label="Nogironlik"
                                value={p.has_disability === null ? null : p.has_disability ? p.disability_type || 'Ha' : "Yo'q"}
                                personal={hidden}
                            />
                            <Field label="Telefon" value={p.phone} personal={hidden} />
                            <Field label="Telegram" value={p.username ? `@${p.username}` : p.telegram_id} personal={hidden} />
                            <Field
                                label="Raqam Telegram orqali tasdiqlangan"
                                value={p.phone_verified_at ? formatDateTime(p.phone_verified_at) : 'Yo‘q (qo‘lda yozilgan)'}
                            />
                            <Field label="Ro'yxatdan o'tgan" value={formatDateTime(p.registered_at)} />
                        </dl>
                    </CardContent>
                </Card>

                <Card>
                    <CardHeader>
                        <CardTitle>Videolar va baholar</CardTitle>
                    </CardHeader>
                    <CardContent className="p-0">
                        <Table>
                            <TableHeader>
                                <TableRow>
                                    <TableHead>Bosqich</TableHead>
                                    <TableHead>Topshiriq</TableHead>
                                    <TableHead>Holati</TableHead>
                                    <TableHead>Hakam baholari</TableHead>
                                    <TableHead className="text-right">Ball</TableHead>
                                    <TableHead>Yuborilgan</TableHead>
                                </TableRow>
                            </TableHeader>
                            <TableBody>
                                {submissions.map((s) => (
                                    <TableRow key={s.id}>
                                        <TableCell>{s.task.stage}</TableCell>
                                        <TableCell>
                                            <Link href={`/submissions/${s.id}`} className="hover:underline">
                                                {s.task.title}
                                            </Link>
                                        </TableCell>
                                        <TableCell>
                                            <Badge variant={statusVariant[s.status]}>{s.status_label}</Badge>
                                        </TableCell>
                                        <TableCell className="text-muted-foreground text-sm">
                                            {s.scores.length ? s.scores.map((sc) => `${sc.judge}: ${sc.score}`).join(', ') : '—'}
                                        </TableCell>
                                        <TableCell className="text-right font-semibold">{formatScore(s.final_score)}</TableCell>
                                        <TableCell className="text-muted-foreground">{formatDateTime(s.created_at)}</TableCell>
                                    </TableRow>
                                ))}
                                {submissions.length === 0 && (
                                    <TableRow>
                                        <TableCell colSpan={6} className="text-muted-foreground h-16 text-center">
                                            Hali video yubormagan
                                        </TableCell>
                                    </TableRow>
                                )}
                            </TableBody>
                        </Table>
                    </CardContent>
                </Card>

                {appeals.length > 0 && (
                    <Card>
                        <CardHeader>
                            <CardTitle>Apellyatsiyalar</CardTitle>
                        </CardHeader>
                        <CardContent className="grid gap-3">
                            {appeals.map((a) => (
                                <div key={a.id} className="rounded-md border p-3 text-sm">
                                    <div className="text-muted-foreground mb-1 text-xs">{formatDateTime(a.created_at)}</div>
                                    <p className="whitespace-pre-wrap">{a.message}</p>
                                    {a.answer && <p className="bg-muted mt-2 rounded p-2 whitespace-pre-wrap">↳ {a.answer}</p>}
                                </div>
                            ))}
                        </CardContent>
                    </Card>
                )}
            </div>
        </AppLayout>
    );
}
