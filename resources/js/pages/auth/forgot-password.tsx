import { Link, useForm } from '@inertiajs/react';
import { LoaderCircleIcon } from 'lucide-react';
import type { FormEvent } from 'react';
import { route } from 'ziggy-js';

import { Field } from '@/components/field';
import { Alert, AlertDescription } from '@/components/ui/alert';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import AuthLayout from '@/layouts/auth-layout';

export default function ForgotPassword({ status }: { status?: string }) {
    const form = useForm({ email: '' });

    const submit = (event: FormEvent) => {
        event.preventDefault();
        form.post(route('password.email'));
    };

    return (
        <AuthLayout title="Reset your password" description="We email you a link to choose a new one">
            {status && (
                <Alert variant="info" className="mb-5">
                    <AlertDescription>{status}</AlertDescription>
                </Alert>
            )}
            <form onSubmit={submit} className="grid gap-5">
                <Field id="email" label="Email" error={form.errors.email}>
                    <Input
                        id="email"
                        type="email"
                        autoComplete="username"
                        autoFocus
                        required
                        value={form.data.email}
                        onChange={(e) => form.setData('email', e.target.value)}
                        aria-invalid={!!form.errors.email}
                    />
                </Field>
                <Button type="submit" className="w-full" disabled={form.processing}>
                    {form.processing && <LoaderCircleIcon className="animate-spin" />}
                    Email me a reset link
                </Button>
            </form>
            <p className="mt-5 text-center text-sm text-muted-foreground">
                Remembered it?{' '}
                <Link href={route('login')} className="text-foreground underline-offset-4 hover:underline">
                    Sign in
                </Link>
            </p>
        </AuthLayout>
    );
}
