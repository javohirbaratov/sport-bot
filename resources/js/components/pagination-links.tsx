import { Button } from '@/components/ui/button';
import { type Paginated } from '@/types';
import { Link } from '@inertiajs/react';

function cleanLabel(label: string): string {
    return label.replace('&laquo; Previous', '‹').replace('Next &raquo;', '›').replace('pagination.previous', '‹').replace('pagination.next', '›');
}

export function PaginationLinks<T>({ page }: { page: Paginated<T> }) {
    if (page.last_page <= 1) {
        return <p className="text-muted-foreground text-sm">Jami: {page.total}</p>;
    }

    return (
        <div className="flex flex-wrap items-center justify-between gap-2">
            <p className="text-muted-foreground text-sm">
                {page.from}–{page.to} / {page.total}
            </p>
            <div className="flex flex-wrap gap-1">
                {page.links.map((link, i) =>
                    link.url ? (
                        <Button key={i} asChild size="sm" variant={link.active ? 'default' : 'outline'}>
                            <Link href={link.url} preserveScroll preserveState>
                                {cleanLabel(link.label)}
                            </Link>
                        </Button>
                    ) : (
                        <Button key={i} size="sm" variant="outline" disabled>
                            {cleanLabel(link.label)}
                        </Button>
                    ),
                )}
            </div>
        </div>
    );
}
