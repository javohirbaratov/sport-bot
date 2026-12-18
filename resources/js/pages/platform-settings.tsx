import InputError from '@/components/input-error';
import { PageHeader } from '@/components/page-header';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Textarea } from '@/components/ui/textarea';
import AppLayout from '@/layouts/app-layout';
import { type BreadcrumbItem } from '@/types';
import { Head, useForm } from '@inertiajs/react';
import { type FormEvent } from 'react';

interface Settings {
    score_min: number;
    score_max: number;
    judges_per_submission: number;
    contact_usernames: string[];
    appeal_text: string;
    welcome_text: string;
    report_time: string;
    report_chat_id: string;
}

const breadcrumbs: BreadcrumbItem[] = [{ title: 'Platforma sozlamalari', href: '/platform-settings' }];

export default function PlatformSettings({ settings }: { settings: Settings }) {
    const form = useForm({
        ...settings,
        contacts: settings.contact_usernames.map((u) => `@${u}`).join('\n'),
    });

    const submit = (e: FormEvent) => {
        e.preventDefault();
        form.transform(({ contacts, ...data }) => ({
            ...data,
            contact_usernames: contacts
                .split(/[\s,]+/)
                .map((s) => s.trim())
                .filter(Boolean),
        }));
        form.put('/platform-settings', { preserveScroll: true });
    };

    const contactErrors = Object.entries(form.errors)
        .filter(([k]) => k.startsWith('contact_usernames'))
        .map(([, v]) => v);

    return (
        <AppLayout breadcrumbs={breadcrumbs}>
            <Head title="Platforma sozlamalari" />
            <form onSubmit={submit} className="flex max-w-3xl flex-1 flex-col gap-4 p-4">
                <PageHeader title="Platforma sozlamalari" description="Baholash qoidalari va botdagi matnlar." />

                <Card>
                    <CardHeader>
                        <CardTitle>Baholash</CardTitle>
                        <CardDescription>
                            Hakamlar botidagi ball tugmalari va yakuniy ball hisobi. O'zgartirish faqat yangi baholarga ta'sir qiladi.
                        </CardDescription>
                    </CardHeader>
                    <CardContent className="grid gap-4 sm:grid-cols-3">
                        <div className="grid gap-2">
                            <Label htmlFor="score_min">Minimal ball</Label>
                            <Input
                                id="score_min"
                                type="number"
                                value={form.data.score_min}
                                onChange={(e) => form.setData('score_min', Number(e.target.value))}
                            />
                            <InputError message={form.errors.score_min} />
                        </div>
                        <div className="grid gap-2">
                            <Label htmlFor="score_max">Maksimal ball</Label>
                            <Input
                                id="score_max"
                                type="number"
                                value={form.data.score_max}
                                onChange={(e) => form.setData('score_max', Number(e.target.value))}
                            />
                            <InputError message={form.errors.score_max} />
                        </div>
                        <div className="grid gap-2">
                            <Label htmlFor="judges">Har bir videoga hakamlar soni</Label>
                            <Input
                                id="judges"
                                type="number"
                                min={1}
                                value={form.data.judges_per_submission}
                                onChange={(e) => form.setData('judges_per_submission', Number(e.target.value))}
                            />
                            <InputError message={form.errors.judges_per_submission} />
                        </div>
                    </CardContent>
                </Card>

                <Card>
                    <CardHeader>
                        <CardTitle>Apellyatsiya bo'limi</CardTitle>
                        <CardDescription>Botdagi "✉️ Apellyatsiya" tugmasi bosilganda ko'rinadi.</CardDescription>
                    </CardHeader>
                    <CardContent className="grid gap-4">
                        <div className="grid gap-2">
                            <Label htmlFor="appeal_text">Rasmiy matn</Label>
                            <Textarea
                                id="appeal_text"
                                rows={4}
                                value={form.data.appeal_text}
                                onChange={(e) => form.setData('appeal_text', e.target.value)}
                            />
                            <InputError message={form.errors.appeal_text} />
                        </div>
                        <div className="grid gap-2">
                            <Label htmlFor="contacts">Mas'ul shaxslarning Telegram manzillari (har biri yangi qatorda)</Label>
                            <Textarea
                                id="contacts"
                                rows={3}
                                value={form.data.contacts}
                                onChange={(e) => form.setData('contacts', e.target.value)}
                                placeholder={'@seleksiya_admin\n@futbol_masul'}
                                className="font-mono"
                            />
                            {contactErrors.map((err, i) => (
                                <InputError key={i} message={err} />
                            ))}
                        </div>
                    </CardContent>
                </Card>

                <Card>
                    <CardHeader>
                        <CardTitle>Kirish matni</CardTitle>
                        <CardDescription>/start bosilganda, ro'yxatdan o'tishdan oldin ko'rinadi.</CardDescription>
                    </CardHeader>
                    <CardContent className="grid gap-2">
                        <Textarea rows={4} value={form.data.welcome_text} onChange={(e) => form.setData('welcome_text', e.target.value)} />
                        <InputError message={form.errors.welcome_text} />
                    </CardContent>
                </Card>

                <Card>
                    <CardHeader>
                        <CardTitle>Kunlik hisobot</CardTitle>
                        <CardDescription>
                            Har kuni shu vaqtda tuman va mahalla kesimidagi statistika Excel fayl sifatida tayyorlanadi (Statistika bo'limidagi
                            arxiv). Chat ID kiritilsa, fayl Telegram orqali ham yuboriladi: botni guruhga qo'shing va guruh ID sini yozing.
                        </CardDescription>
                    </CardHeader>
                    <CardContent className="grid gap-4 sm:grid-cols-2">
                        <div className="grid gap-2">
                            <Label htmlFor="report_time">Vaqti</Label>
                            <Input
                                id="report_time"
                                type="time"
                                value={form.data.report_time}
                                onChange={(e) => form.setData('report_time', e.target.value)}
                            />
                            <InputError message={form.errors.report_time} />
                        </div>
                        <div className="grid gap-2">
                            <Label htmlFor="report_chat_id">Telegram chat ID (ixtiyoriy)</Label>
                            <Input
                                id="report_chat_id"
                                value={form.data.report_chat_id ?? ''}
                                onChange={(e) => form.setData('report_chat_id', e.target.value)}
                                placeholder="-1001234567890"
                            />
                            <InputError message={form.errors.report_chat_id} />
                        </div>
                    </CardContent>
                </Card>

                <div>
                    <Button type="submit" disabled={form.processing}>
                        Saqlash
                    </Button>
                </div>
            </form>
        </AppLayout>
    );
}
