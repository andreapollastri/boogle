import { Link, router, useForm } from '@inertiajs/react';
import { REGEXP_ONLY_DIGITS } from 'input-otp';
import { LoaderCircleIcon } from 'lucide-react';
import { useEffect, type FormEvent } from 'react';
import { route } from 'ziggy-js';

import { InputError } from '@/components/field';
import { Alert, AlertDescription } from '@/components/ui/alert';
import { Button } from '@/components/ui/button';
import { InputOTP, InputOTPGroup, InputOTPSeparator, InputOTPSlot } from '@/components/ui/input-otp';
import AuthLayout from '@/layouts/auth-layout';

export default function EmailCode({ status, pending, email, minutes }: { status?: string; pending: boolean; email: string; minutes: number }) {
    const form = useForm({ code: '' });

    useEffect(() => {
        if (form.data.code.length === 6 && !form.processing) submit();
        // eslint-disable-next-line react-hooks/exhaustive-deps
    }, [form.data.code]);

    const submit = (event?: FormEvent) => {
        event?.preventDefault();
        form.post(route('email-code.store'), { onError: () => form.reset('code') });
    };

    return (
        <AuthLayout title="Check your email" description={`We sent a 6-digit code to ${email}. It works for ${minutes} minutes.`}>
            {status && (
                <Alert variant="info" className="mb-5">
                    <AlertDescription>{status}</AlertDescription>
                </Alert>
            )}
            <form onSubmit={submit} className="grid gap-5">
                <div className="grid justify-items-center gap-2">
                    <InputOTP maxLength={6} pattern={REGEXP_ONLY_DIGITS} autoFocus value={form.data.code} onChange={(value) => form.setData('code', value)} aria-label="Code from the email">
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
                <Button type="submit" className="w-full" disabled={form.processing || !pending}>
                    {form.processing && <LoaderCircleIcon className="animate-spin" />}
                    Verify
                </Button>
            </form>
            <div className="mt-5 flex flex-col items-center gap-2 text-sm">
                <button type="button" className="cursor-pointer text-muted-foreground underline-offset-4 hover:text-foreground hover:underline" onClick={() => router.post(route('email-code.resend'))}>
                    Send me a new code
                </button>
                <Link href={route('login')} className="text-xs text-muted-foreground hover:text-foreground">
                    Back to sign in
                </Link>
            </div>
        </AuthLayout>
    );
}
