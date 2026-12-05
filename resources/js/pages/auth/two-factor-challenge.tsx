import { Link, router, useForm } from '@inertiajs/react';
import { usePasskeyVerify } from '@laravel/passkeys/react';
import { REGEXP_ONLY_DIGITS } from 'input-otp';
import { KeyRoundIcon, LoaderCircleIcon, MailIcon, SmartphoneIcon } from 'lucide-react';
import { useEffect, useState, type FormEvent } from 'react';
import { route } from 'ziggy-js';

import { Field, InputError } from '@/components/field';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { InputOTP, InputOTPGroup, InputOTPSeparator, InputOTPSlot } from '@/components/ui/input-otp';
import AuthLayout from '@/layouts/auth-layout';

type Method = 'app' | 'recovery' | 'passkey';

interface Props {
    /** The account has an authenticator app: its code (or a recovery code) is the default way. */
    authenticatorApp?: boolean;
    /** The account has passkeys or security keys: one of them can be the second factor. */
    passkeys?: boolean;
    /** The account receives codes by email. */
    emailCodes?: boolean;
}

export default function TwoFactorChallenge({ authenticatorApp = true, passkeys = false, emailCodes = false }: Props) {
    const [method, setMethod] = useState<Method>(authenticatorApp ? 'app' : 'passkey');
    const form = useForm({ code: '', recovery_code: '' });
    const passkey = usePasskeyVerify({
        routes: { options: route('two-factor.passkey.options'), submit: route('two-factor.passkey') },
        onSuccess: (response) => router.visit((response as { redirect?: string }).redirect ?? route('panel.dashboard')),
    });

    // Six digits are a complete code: send it without waiting for a click.
    useEffect(() => {
        if (method === 'app' && form.data.code.length === 6 && !form.processing) submit();
        // eslint-disable-next-line react-hooks/exhaustive-deps
    }, [form.data.code]);

    const submit = (event?: FormEvent) => {
        event?.preventDefault();
        form.transform((data) => (method === 'recovery' ? { recovery_code: data.recovery_code } : { code: data.code }));
        form.post(route('two-factor.store'), { onError: () => form.reset('code') });
    };

    const switchTo = (next: Method) => {
        setMethod(next);
        form.clearErrors();
    };

    const description = {
        app: 'Enter the 6-digit code from your authenticator app.',
        recovery: 'Enter one of the recovery codes you saved when you turned it on.',
        passkey: 'Use a passkey or a security key of this account.',
    }[method];

    const linkClass = 'inline-flex cursor-pointer items-center gap-1.5 text-muted-foreground underline-offset-4 hover:text-foreground hover:underline';

    return (
        <AuthLayout title="Two-factor authentication" description={description}>
            {method === 'passkey' ? (
                <div className="grid gap-3">
                    <Button type="button" className="w-full" onClick={passkey.verify} disabled={passkey.isLoading || !passkey.isSupported} autoFocus>
                        {passkey.isLoading ? <LoaderCircleIcon className="animate-spin" /> : <KeyRoundIcon />}
                        Use a passkey
                    </Button>
                    {!passkey.isSupported && <p className="text-center text-xs text-muted-foreground">This browser cannot use passkeys.</p>}
                    <InputError message={passkey.error ?? undefined} className="text-center" />
                </div>
            ) : (
                <form onSubmit={submit} className="grid gap-5">
                    {method === 'recovery' ? (
                        <Field id="recovery_code" label="Recovery code" error={form.errors.recovery_code}>
                            <Input
                                id="recovery_code"
                                autoComplete="one-time-code"
                                autoFocus
                                className="font-mono"
                                placeholder="abcde-fghij"
                                value={form.data.recovery_code}
                                onChange={(e) => form.setData('recovery_code', e.target.value)}
                                aria-invalid={!!form.errors.recovery_code}
                            />
                        </Field>
                    ) : (
                        <div className="grid justify-items-center gap-2">
                            <InputOTP maxLength={6} pattern={REGEXP_ONLY_DIGITS} autoFocus value={form.data.code} onChange={(value) => form.setData('code', value)} aria-label="Authentication code">
                                <InputOTPGroup>
                                    <InputOTPSlot index={0} />
                                    <InputOTPSlot index={1} />
                                    <InputOTPSlot index={2} />
                                </InputOTPGroup>
                                <InputOTPSeparator />
                                <InputOTPGroup>
                                    <InputOTPSlot index={3} />
                                    <InputOTPSlot index={4} />
                                    <InputOTPSlot index={5} />
                                </InputOTPGroup>
                            </InputOTP>
                            <InputError message={form.errors.code} />
                        </div>
                    )}
                    <Button type="submit" className="w-full" disabled={form.processing}>
                        {form.processing && <LoaderCircleIcon className="animate-spin" />}
                        Verify
                    </Button>
                </form>
            )}
            <div className="mt-5 flex flex-col items-center gap-2 text-sm">
                {authenticatorApp && method !== 'app' && (
                    <button type="button" className={linkClass} onClick={() => switchTo('app')}>
                        <SmartphoneIcon className="size-3.5" />
                        Use the authenticator app
                    </button>
                )}
                {passkeys && method !== 'passkey' && (
                    <button type="button" className={linkClass} onClick={() => switchTo('passkey')}>
                        <KeyRoundIcon className="size-3.5" />
                        Use a passkey or a security key
                    </button>
                )}
                {authenticatorApp && method !== 'recovery' && (
                    <button type="button" className={linkClass} onClick={() => switchTo('recovery')}>
                        Use a recovery code
                    </button>
                )}
                {emailCodes && (
                    <button type="button" className={linkClass} onClick={() => router.post(route('email-code.resend'))}>
                        <MailIcon className="size-3.5" />
                        Send me a code by email instead
                    </button>
                )}
                <Link href={route('login')} className="text-xs text-muted-foreground hover:text-foreground">
                    Back to sign in
                </Link>
            </div>
        </AuthLayout>
    );
}
