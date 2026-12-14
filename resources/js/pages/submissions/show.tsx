import { PageHeader } from '@/components/page-header';
import { ParticipantInfo } from '@/components/participant-info';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import AppLayout from '@/layouts/app-layout';
import { formatBytes, formatDateTime, formatDuration } from '@/lib/format';
import { type BreadcrumbItem, type ParticipantCard, type SubmissionRow } from '@/types';
import { Head } from '@inertiajs/react';
import { Download } from 'lucide-react';
import { useState } from 'react';

interface Props {
    submission: SubmissionRow & {
        file_size: number | null;
        duration: number | null;
        video_url: string;
        task_description: string;
    };
    participant: ParticipantCard;
}

export default function SubmissionShow({ submission, participant }: Props) {
    const [failed, setFailed] = useState(false);
    const breadcrumbs: BreadcrumbItem[] = [
        { title: 'Natijalar', href: '/submissions' },
        { title: `#${submission.id}`, href: `/submissions/${submission.id}` },
    ];

    return (
        <AppLayout breadcrumbs={breadcrumbs}>
            <Head title={`Natija #${submission.id}`} />
            <div className="flex flex-1 flex-col gap-4 p-4">
                <PageHeader
                    title={`${participant.name} — ${submission.task.title}`}
                    description={`${submission.task.sport ?? ''} · ${formatDateTime(submission.created_at)}`}
                    actions={
                        <Button asChild variant="outline">
                            <a href={submission.video_url} download={`natija-${submission.id}.mp4`}>
                                <Download /> Yuklab olish
                            </a>
                        </Button>
                    }
                />

                <div className="grid gap-4 lg:grid-cols-3">
                    <Card className="lg:col-span-2">
                        <CardContent>
                            {failed ? (
                                <div className="text-muted-foreground flex aspect-video items-center justify-center rounded-md border text-center text-sm">
                                    Videoni yuklab bo'lmadi. Bot tokeni to'g'ri ekanini tekshiring va sahifani yangilang.
                                </div>
                            ) : (
                                <video
                                    src={submission.video_url}
                                    controls
                                    playsInline
                                    preload="metadata"
                                    className="max-h-[70vh] w-full rounded-md bg-black"
                                    onError={() => setFailed(true)}
                                />
                            )}
                            <p className="text-muted-foreground mt-2 text-xs">
                                Davomiyligi: {formatDuration(submission.duration)} · Hajmi: {formatBytes(submission.file_size)}
                            </p>
                        </CardContent>
                    </Card>

                    <div className="grid content-start gap-4">
                        <Card>
                            <CardHeader>
                                <CardTitle>Ishtirokchi</CardTitle>
                            </CardHeader>
                            <CardContent>
                                <ParticipantInfo participant={participant} linkName />
                            </CardContent>
                        </Card>
                        <Card>
                            <CardHeader>
                                <CardTitle>Topshiriq</CardTitle>
                            </CardHeader>
                            <CardContent className="grid gap-1 text-sm">
                                <div className="font-medium">{submission.task.title}</div>
                                <p className="text-muted-foreground whitespace-pre-line">{submission.task_description}</p>
                            </CardContent>
                        </Card>
                    </div>
                </div>
            </div>
        </AppLayout>
    );
}
