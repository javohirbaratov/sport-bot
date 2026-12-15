import InputError from '@/components/input-error';
import TextLink from '@/components/text-link';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import AuthLayout from '@/layouts/auth-layout';
import { Head, useForm } from '@inertiajs/react';
import { LoaderCircle } from 'lucide-react';
import { type FormEvent } from 'react';

export default function TwoFactorChallenge() {
    const form = useForm({ code: '' });

    const submit = (e: FormEvent) => {
        e.preventDefault();
        form.post(route('two-factor.verify'), { onFinish: () => form.reset('code') });
    };

    return (
        <AuthLayout title="Tasdiqlash kodi" description="Authenticator ilovasidagi 6 xonali kodni kiriting">
            <Head title="2FA" />
            <form onSubmit={submit} className="grid gap-2">
                <Label htmlFor="code">Kod</Label>
                <Input
                    id="code"
                    inputMode="numeric"
                    autoComplete="one-time-code"
                    autoFocus
                    placeholder="123456"
                    value={form.data.code}
                    onChange={(e) => form.setData('code', e.target.value)}
                />
                <InputError message={form.errors.code} />
                <Button type="submit" className="mt-2 w-full" disabled={form.processing}>
                    {form.processing && <LoaderCircle className="size-4 animate-spin" />}
                    Kirish
                </Button>
                <p className="text-muted-foreground mt-2 text-center text-xs">
                    Telefonni yo'qotdingizmi? Server administratori <code>php artisan admin:reset-2fa</code> bilan 2FA ni qayta sozlaydi.
                </p>
                <TextLink href={route('logout')} method="post" as="button" className="mx-auto text-xs">
                    Chiqish
                </TextLink>
            </form>
        </AuthLayout>
    );
}
