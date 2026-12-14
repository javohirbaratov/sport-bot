import { Badge } from '@/components/ui/badge';
import { formatDateTime, stepLabels } from '@/lib/format';
import { type ParticipantCard } from '@/types';
import { Link } from '@inertiajs/react';

export function ParticipantInfo({ participant, linkName = false }: { participant: ParticipantCard; linkName?: boolean }) {
    const rows: [string, React.ReactNode][] = [
        ['Telefon', participant.phone ? <a href={`tel:${participant.phone}`}>{participant.phone}</a> : '—'],
        [
            'Telegram',
            participant.username ? (
                <a href={`https://t.me/${participant.username}`} target="_blank" rel="noreferrer">
                    @{participant.username}
                </a>
            ) : (
                `ID ${participant.telegram_id}`
            ),
        ],
        ["O'qish joyi", participant.study_place ?? '—'],
        ['Sport turi', participant.sport ?? '—'],
        ['Holati', <Badge variant="secondary">{stepLabels[participant.step]}</Badge>],
        ["Ro'yxatdan o'tgan", formatDateTime(participant.registered_at)],
    ];

    return (
        <div className="grid gap-3">
            <div className="text-lg font-semibold">
                {linkName ? (
                    <Link href={`/participants/${participant.id}`} className="hover:underline">
                        {participant.name}
                    </Link>
                ) : (
                    participant.name
                )}
            </div>
            <dl className="grid gap-2 text-sm">
                {rows.map(([label, value]) => (
                    <div key={label} className="grid grid-cols-[9rem_1fr] gap-2">
                        <dt className="text-muted-foreground">{label}</dt>
                        <dd className="break-words">{value}</dd>
                    </div>
                ))}
            </dl>
        </div>
    );
}
