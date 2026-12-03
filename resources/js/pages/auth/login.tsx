import { Link, useForm } from '@inertiajs/react';
import { LoaderCircleIcon } from 'lucide-react';
import type { FormEvent } from 'react';
import { route } from 'ziggy-js';

import { Field } from '@/components/field';
import { Alert, AlertDescription } from '@/components/ui/alert';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import AuthLayout from '@/layouts/auth-layout';

export default function Login({ status }: { status?: string }) {
    const form = useForm({ email: '', password: '', remember: false });

    const submit = (event: FormEvent) => {
        event.preventDefault();
        form.post(route('login'), { onFinish: () => form.reset('password') });
    };

    return (
        <AuthLayout title="Sign in to Boogle" description="Exceptions and uptime of your applications">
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
                        placeholder="you@company.com"
                    />
                </Field>
                <Field
                    id="password"
                    label="Password"
                    error={form.errors.password}
                    action={
                        <Link href={route('password.request')} className="text-xs text-muted-foreground underline-offset-4 hover:text-foreground hover:underline">
                            Forgot it?
                        </Link>
                    }
                >
                    <Input
                        id="password"
                        type="password"
                        autoComplete="current-password"
                        required
                        value={form.data.password}
                        onChange={(e) => form.setData('password', e.target.value)}
                        aria-invalid={!!form.errors.password}
                    />
                </Field>
                <div className="flex items-center gap-2">
                    <Checkbox id="remember" checked={form.data.remember} onCheckedChange={(v) => form.setData('remember', v === true)} />
                    <Label htmlFor="remember" className="font-normal">
                        Keep me signed in
                    </Label>
                </div>
                <Button type="submit" className="w-full" disabled={form.processing}>
                    {form.processing && <LoaderCircleIcon className="animate-spin" />}
                    Sign in
                </Button>
            </form>
        </AuthLayout>
    );
}
