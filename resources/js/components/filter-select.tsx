import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '@/components/ui/select';

interface Props {
    value: string | number | null;
    onChange: (value: string | null) => void;
    allLabel: string;
    options: { value: string | number; label: string }[];
    className?: string;
}

export function FilterSelect({ value, onChange, allLabel, options, className = 'w-44' }: Props) {
    return (
        <Select value={value !== null ? String(value) : 'all'} onValueChange={(v) => onChange(v === 'all' ? null : v)}>
            <SelectTrigger className={className}>
                <SelectValue />
            </SelectTrigger>
            <SelectContent>
                <SelectItem value="all">{allLabel}</SelectItem>
                {options.map((o) => (
                    <SelectItem key={o.value} value={String(o.value)}>
                        {o.label}
                    </SelectItem>
                ))}
            </SelectContent>
        </Select>
    );
}
