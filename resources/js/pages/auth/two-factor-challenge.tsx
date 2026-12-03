import { Link, useForm } from '@inertiajs/react';
import { REGEXP_ONLY_DIGITS } from 'input-otp';
import { LoaderCircleIcon } from 'lucide-react';
import { useEffect, useState, type FormEvent } from 'react';
import { route } from 'ziggy-js';

import { Field, InputError } from '@/components/field';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { InputOTP, InputOTPGroup, InputOTPSeparator, InputOTPSlot } from '@/components/ui/input-otp';
import AuthLayout from '@/layouts/auth-layout';

export default function TwoFactorChallenge() {
    const [recovery, setRecovery] = useState(false);
    const form = useForm({ code: '', recovery_code: '' });

    // Six digits are a complete code: send it without waiting for a click.
    useEffect(() => {
        if (!recovery && form.data.code.length === 6 && !form.processing) submit();
        // eslint-disable-next-line react-hooks/exhaustive-deps
    }, [form.data.code]);

    const submit = (event?: FormEvent) => {
        event?.preventDefault();
        form.transform((data) => (recovery ? { recovery_code: data.recovery_code } : { code: data.code }));
        form.post(route('two-factor.store'), { onError: () => form.reset('code') });
    };

    return (
        <AuthLayout
            title="Two-factor authentication"
            description={recovery ? 'Enter one of the recovery codes you saved when you turned it on.' : 'Enter the 6-digit code from your authenticator app.'}
        >
            <form onSubmit={submit} className="grid gap-5">
                {recovery ? (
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
                        <InputOTP
                            maxLength={6}
                            pattern={REGEXP_ONLY_DIGITS}
                            autoFocus
                            value={form.data.code}
                            onChange={(value) => form.setData('code', value)}
                            aria-label="Authentication code"
                        >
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
            <div className="mt-5 flex flex-col items-center gap-2 text-sm">
                <button
                    type="button"
                    className="cursor-pointer text-muted-foreground underline-offset-4 hover:text-foreground hover:underline"
                    onClick={() => {
                        setRecovery((r) => !r);
                        form.clearErrors();
                    }}
                >
                    {recovery ? 'Use the authenticator app' : 'Use a recovery code'}
                </button>
                <Link href={route('login')} className="text-xs text-muted-foreground hover:text-foreground">
                    Back to sign in
                </Link>
            </div>
        </AuthLayout>
    );
}
