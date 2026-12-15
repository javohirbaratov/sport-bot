import { TableCell, TableRow } from '@/components/ui/table';

export function EmptyRow({ colSpan, children }: { colSpan: number; children: React.ReactNode }) {
    return (
        <TableRow>
            <TableCell colSpan={colSpan} className="text-muted-foreground h-24 text-center">
                {children}
            </TableCell>
        </TableRow>
    );
}
