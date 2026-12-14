import { Input } from '@/components/ui/input';
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '@/components/ui/select';
import { router } from '@inertiajs/react';
import { Search } from 'lucide-react';
import { type FormEvent, useState } from 'react';

const ALL = 'all';

interface Option {
    id: number;
    name: string;
}

interface Props {
    url: string;
    filters: Record<string, string | number | null>;
    sports: Option[];
    tasks?: { id: number; title: string; sport_id: number }[];
}

/** Natijalar va ishtirokchilar ro'yxati uchun qidiruv + sport/topshiriq filtrlari. */
export function ParticipantFilters({ url, filters, sports, tasks }: Props) {
    const [search, setSearch] = useState(String(filters.search ?? ''));

    const apply = (changes: Record<string, string | number | null>) => {
        const next = { ...filters, ...changes };
        const query = Object.fromEntries(Object.entries(next).filter(([, v]) => v !== null && v !== '' && v !== ALL));
        router.get(url, query, { preserveState: true, replace: true });
    };

    const submitSearch = (e: FormEvent) => {
        e.preventDefault();
        apply({ search: search.trim() || null });
    };

    const visibleTasks = tasks?.filter((t) => !filters.sport || t.sport_id === Number(filters.sport));

    return (
        <div className="flex flex-wrap items-center gap-2">
            <form onSubmit={submitSearch} className="relative">
                <Search className="text-muted-foreground absolute top-1/2 left-2.5 size-4 -translate-y-1/2" />
                <Input
                    value={search}
                    onChange={(e) => setSearch(e.target.value)}
                    onBlur={() => search.trim() !== String(filters.search ?? '') && apply({ search: search.trim() || null })}
                    placeholder="Ism, telefon, o'qish joyi..."
                    className="w-64 pl-8"
                />
            </form>

            <Select value={filters.sport ? String(filters.sport) : ALL} onValueChange={(v) => apply({ sport: v, task: null })}>
                <SelectTrigger className="w-44">
                    <SelectValue />
                </SelectTrigger>
                <SelectContent>
                    <SelectItem value={ALL}>Barcha sport turlari</SelectItem>
                    {sports.map((s) => (
                        <SelectItem key={s.id} value={String(s.id)}>
                            {s.name}
                        </SelectItem>
                    ))}
                </SelectContent>
            </Select>

            {visibleTasks && (
                <Select value={filters.task ? String(filters.task) : ALL} onValueChange={(v) => apply({ task: v })}>
                    <SelectTrigger className="w-56">
                        <SelectValue />
                    </SelectTrigger>
                    <SelectContent>
                        <SelectItem value={ALL}>Barcha topshiriqlar</SelectItem>
                        {visibleTasks.map((t) => (
                            <SelectItem key={t.id} value={String(t.id)}>
                                {t.title}
                            </SelectItem>
                        ))}
                    </SelectContent>
                </Select>
            )}
        </div>
    );
}
