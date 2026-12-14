import { Toaster } from '@/components/ui/sonner';
import { type SharedData } from '@/types';
import { usePage } from '@inertiajs/react';
import { useEffect } from 'react';
import { toast } from 'sonner';

/** Laravel'dan kelgan flash xabarlarni (success / error) toast sifatida ko'rsatadi. */
export function FlashToaster() {
    const { flash } = usePage<SharedData>().props;

    useEffect(() => {
        if (flash?.success) toast.success(flash.success);
        if (flash?.error) toast.error(flash.error);
    }, [flash]);

    return <Toaster richColors position="top-right" />;
}
