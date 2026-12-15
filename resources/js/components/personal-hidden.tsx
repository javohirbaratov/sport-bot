import { Lock } from 'lucide-react';

/** Oddiy admin uchun shaxsiy ma'lumot o'rnida. */
export function PersonalHidden() {
    return (
        <span className="text-muted-foreground inline-flex items-center gap-1 text-xs" title="Faqat bosh admin ko'radi">
            <Lock className="size-3" /> yashirin
        </span>
    );
}
