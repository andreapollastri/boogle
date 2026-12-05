import { router, useForm } from '@inertiajs/react';
import { usePasskeyVerify } from '@laravel/passkeys/react';
import { Building2Icon, KeyRoundIcon, LoaderCircleIcon } from 'lucide-react';
import type { FormEvent } from 'react';
import { route } from 'ziggy-js';

import { Field, InputError } from '@/components/field';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import AuthLayout from '@/layouts/auth-layout';

interface Props {
    /** The provider of single sign-on this session came through: a round trip there confirms it is you. */
    provider: { slug: string; name: string } | null;
    passkeys: boolean;
}

export default function ConfirmPassword({ provider, passkeys }: Props) {
    const form = useForm({ password: '' });
    const passkey = usePasskeyVerify({
        routes: { options: '/passkeys/confirm/options', submit: '/passkeys/confirm' },
        onSuccess: (response) => router.visit((response as { redirect?: string }).redirect ?? route('panel.profile')),
    });

    const submit = (event: FormEvent) => {
        event.preventDefault();
        form.post(route('password.confirm.store'), { onFinish: () => form.reset('password') });
    };

    return (
        <AuthLayout title="Confirm it is you" description="This is a sensitive change: confirm your identity to go on.">
            <div className="grid gap-3">
                {provider && (
                    <Button variant="outline" className="w-full" asChild>
                        <a href={`/auth/sso/${provider.slug}`}>
                            <Building2Icon />
                            Confirm with {provider.name}
                        </a>
                    </Button>
                )}
                {passkeys && passkey.isSupported && (
                    <>
                        <Button type="button" variant="outline" className="w-full" onClick={passkey.verify} disabled={passkey.isLoading}>
                            {passkey.isLoading ? <LoaderCircleIcon className="animate-spin" /> : <KeyRoundIcon />}
                            Confirm with a passkey
                        </Button>
                        <InputError message={passkey.error ?? undefined} className="text-center" />
                    </>
                )}
            </div>
            <form onSubmit={submit} className="mt-5 grid gap-5">
                <Field id="password" label="Password" error={form.errors.password}>
                    <Input
                        id="password"
                        type="password"
                        autoComplete="current-password"
                        autoFocus={!provider}
                        required
                        value={form.data.password}
                        onChange={(e) => form.setData('password', e.target.value)}
                        aria-invalid={!!form.errors.password}
                    />
                </Field>
                <Button type="submit" className="w-full" disabled={form.processing}>
                    {form.processing && <LoaderCircleIcon className="animate-spin" />}
                    Confirm
                </Button>
            </form>
        </AuthLayout>
    );
}
