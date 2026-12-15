import InputError from '@/components/input-error';
import TextLink from '@/components/text-link';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import AuthLayout from '@/layouts/auth-layout';
import { Head, useForm } from '@inertiajs/react';
import { LoaderCircle } from 'lucide-react';
import { type FormEvent } from 'react';

export default function TwoFactorSetup({ qrSvg, secret }: { qrSvg: string; secret: string }) {
    const form = useForm({ code: '' });

    const submit = (e: FormEvent) => {
        e.preventDefault();
        form.post(route('two-factor.confirm'), { onFinish: () => form.reset('code') });
    };

    return (
        <AuthLayout title="Ikki bosqichli himoya (2FA)" description="Admin panel uchun 2FA majburiy. Bir marta sozlanadi.">
            <Head title="2FA sozlash" />
            <div className="grid gap-4 text-sm">
                <ol className="text-muted-foreground list-decimal space-y-1 pl-5">
                    <li>Telefoningizga Google Authenticator (yoki shunga o'xshash) ilovasini o'rnating.</li>
                    <li>Ilovada quyidagi QR-kodni skanerlang.</li>
                    <li>Ilova ko'rsatgan 6 xonali kodni kiriting.</li>
                </ol>
                <div className="mx-auto rounded-md bg-white p-2" dangerouslySetInnerHTML={{ __html: qrSvg }} />
                <p className="text-muted-foreground text-center text-xs">
                    Skaner ishlamasa, kalitni qo'lda kiriting: <code className="text-foreground font-mono break-all">{secret}</code>
                </p>
                <form onSubmit={submit} className="grid gap-2">
                    <Label htmlFor="code">Ilovadagi kod</Label>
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
                        Tasdiqlash
                    </Button>
                </form>
                <TextLink href={route('logout')} method="post" as="button" className="mx-auto text-xs">
                    Chiqish
                </TextLink>
            </div>
        </AuthLayout>
    );
}
