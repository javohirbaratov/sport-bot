import { Button } from '@/components/ui/button';
import { Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from '@/components/ui/table';
import { formatDateTime } from '@/lib/format';
import { type SubmissionRow } from '@/types';
import { Link } from '@inertiajs/react';
import { Play } from 'lucide-react';

export function SubmissionsTable({ rows, showParticipant = true }: { rows: SubmissionRow[]; showParticipant?: boolean }) {
    return (
        <Table>
            <TableHeader>
                <TableRow>
                    <TableHead className="w-16">#</TableHead>
                    {showParticipant && <TableHead>Ishtirokchi</TableHead>}
                    {showParticipant && <TableHead>O'qish joyi</TableHead>}
                    <TableHead>Topshiriq</TableHead>
                    <TableHead>Yuborilgan</TableHead>
                    <TableHead className="w-28" />
                </TableRow>
            </TableHeader>
            <TableBody>
                {rows.map((s) => (
                    <TableRow key={s.id}>
                        <TableCell className="text-muted-foreground">{s.id}</TableCell>
                        {showParticipant && (
                            <TableCell>
                                <Link href={`/participants/${s.participant.id}`} className="font-medium hover:underline">
                                    {s.participant.name}
                                </Link>
                                <div className="text-muted-foreground text-xs">{s.participant.phone}</div>
                            </TableCell>
                        )}
                        {showParticipant && <TableCell className="max-w-48 truncate">{s.participant.study_place}</TableCell>}
                        <TableCell>
                            {s.task.title}
                            <div className="text-muted-foreground text-xs">{s.task.sport}</div>
                        </TableCell>
                        <TableCell className="whitespace-nowrap">{formatDateTime(s.created_at)}</TableCell>
                        <TableCell className="text-right">
                            <Button asChild size="sm" variant="outline">
                                <Link href={`/submissions/${s.id}`}>
                                    <Play className="size-3.5" /> Ko'rish
                                </Link>
                            </Button>
                        </TableCell>
                    </TableRow>
                ))}
                {rows.length === 0 && (
                    <TableRow>
                        <TableCell colSpan={showParticipant ? 6 : 4} className="text-muted-foreground h-24 text-center">
                            Videolar topilmadi
                        </TableCell>
                    </TableRow>
                )}
            </TableBody>
        </Table>
    );
}
