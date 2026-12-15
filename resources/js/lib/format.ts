import { type SubmissionStatus } from '@/types';

export function formatDateTime(iso: string | null | undefined): string {
    if (!iso) return '—';
    const d = new Date(iso);
    const pad = (n: number) => String(n).padStart(2, '0');
    return `${pad(d.getDate())}.${pad(d.getMonth() + 1)}.${d.getFullYear()} ${pad(d.getHours())}:${pad(d.getMinutes())}`;
}

export function formatDate(iso: string | null | undefined): string {
    return formatDateTime(iso).split(' ')[0];
}

export function formatBytes(bytes: number | null | undefined): string {
    if (!bytes) return '—';
    if (bytes < 1024 * 1024) return `${(bytes / 1024).toFixed(0)} KB`;
    return `${(bytes / 1024 / 1024).toFixed(1)} MB`;
}

export function formatDuration(seconds: number | null | undefined): string {
    if (!seconds) return '—';
    return `${Math.floor(seconds / 60)}:${String(seconds % 60).padStart(2, '0')}`;
}

export function formatScore(score: number | null | undefined): string {
    if (score === null || score === undefined) return '—';
    return String(Math.round(score * 100) / 100);
}

export const statusVariant: Record<SubmissionStatus, 'default' | 'secondary' | 'destructive' | 'outline'> = {
    pending: 'outline',
    scored: 'default',
    returned: 'destructive',
};

/** Query satrini tuzish: bo'sh qiymatlarni tashlab yuboradi. */
export function cleanQuery(values: Record<string, string | number | null | undefined>): Record<string, string | number> {
    return Object.fromEntries(Object.entries(values).filter(([, v]) => v !== null && v !== undefined && v !== '' && v !== 'all')) as Record<
        string,
        string | number
    >;
}
