import { Link, router, useForm, usePage } from '@inertiajs/react';
import { usePasskeyVerify } from '@laravel/passkeys/react';
import { Building2Icon, KeyRoundIcon, LoaderCircleIcon } from 'lucide-react';
import type { FormEvent } from 'react';
import { route } from 'ziggy-js';

import { Field, InputError } from '@/components/field';
import { Alert, AlertDescription } from '@/components/ui/alert';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import AuthLayout from '@/layouts/auth-layout';

interface Props {
    status?: string;
    providers: Array<{ slug: string; name: string; preset: string }>;
    ssoOnly: boolean;
    passwordSignIn: boolean;
}

function Divider() {
    return (
        <div className="flex items-center gap-3 text-xs text-muted-foreground uppercase">
            <span className="h-px flex-1 bg-border" />
            or
            <span className="h-px flex-1 bg-border" />
        </div>
    );
}

export default function Login({ status, providers = [], ssoOnly = false, passwordSignIn = true }: Props) {
    const { errors } = usePage<{ errors: Record<string, string> }>().props;
    const form = useForm({ email: '', password: '', remember: false });
    const passkey = usePasskeyVerify({
        onSuccess: (response) => router.visit((response as { redirect?: string }).redirect ?? route('panel.dashboard')),
    });

    const submit = (event: FormEvent) => {
        event.preventDefault();
        form.post(route('login'), { onFinish: () => form.reset('password') });
    };

    return (
        <AuthLayout title="Sign in to Boogle" description={passwordSignIn ? 'Exceptions and uptime of your applications' : 'Use the account of your organisation to continue.'}>
            {status && (
                <Alert variant="info" className="mb-5">
                    <AlertDescription>{status}</AlertDescription>
                </Alert>
            )}

            {providers.length > 0 && (
                <div className="mb-5 grid gap-2">
                    {providers.map((provider) => (
                        <Button key={provider.slug} variant="outline" className="w-full" asChild>
                            <a href={`/auth/sso/${provider.slug}`}>
                                <Building2Icon />
                                Continue with {provider.name}
                            </a>
                        </Button>
                    ))}
                    <InputError message={errors.sso} className="text-center" />
                </div>
            )}

            {passwordSignIn && (
                <>
                    {providers.length > 0 && <Divider />}
                    <form onSubmit={submit} className="mt-5 grid gap-5 first:mt-0">
                        <Field id="email" label="Email" error={form.errors.email}>
                            <Input
                                id="email"
                                type="email"
                                autoComplete="username webauthn"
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
                    {passkey.isSupported && (
                        <div className="mt-3 grid gap-2">
                            <Button type="button" variant="ghost" className="w-full" onClick={passkey.verify} disabled={passkey.isLoading}>
                                {passkey.isLoading ? <LoaderCircleIcon className="animate-spin" /> : <KeyRoundIcon />}
                                Sign in with a passkey
                            </Button>
                            <InputError message={passkey.error ?? undefined} className="text-center" />
                        </div>
                    )}
                </>
            )}

            {ssoOnly && (
                <p className="mt-5 text-center text-xs text-muted-foreground">
                    {passwordSignIn ? (
                        <Link href={route('login')} className="underline-offset-4 hover:underline">
                            Back to single sign-on
                        </Link>
                    ) : (
                        <Link href={`${route('login')}?local=1`} className="underline-offset-4 hover:underline">
                            Administrator? Sign in with a password
                        </Link>
                    )}
                </p>
            )}
        </AuthLayout>
    );
}
