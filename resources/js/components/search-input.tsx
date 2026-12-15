import { Input } from '@/components/ui/input';
import { Search } from 'lucide-react';
import { type FormEvent, useState } from 'react';

/** Enter yoki maydondan chiqqanda qidiradi. */
export function SearchInput({ value, onSearch, placeholder }: { value: string | null; onSearch: (v: string | null) => void; placeholder: string }) {
    const [text, setText] = useState(value ?? '');

    const submit = (e?: FormEvent) => {
        e?.preventDefault();
        if (text.trim() !== (value ?? '')) onSearch(text.trim() || null);
    };

    return (
        <form onSubmit={submit} className="relative">
            <Search className="text-muted-foreground absolute top-1/2 left-2.5 size-4 -translate-y-1/2" />
            <Input value={text} onChange={(e) => setText(e.target.value)} onBlur={() => submit()} placeholder={placeholder} className="w-64 pl-8" />
        </form>
    );
}
