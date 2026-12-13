import { router, useForm } from '@inertiajs/react';
import { usePasskeyRegister } from '@laravel/passkeys/react';
import { REGEXP_ONLY_DIGITS } from 'input-otp';
import { BellIcon, Building2Icon, FingerprintIcon, KeyRoundIcon, LoaderCircleIcon, MailIcon, MonitorIcon, MoonIcon, PaletteIcon, PlusIcon, ShieldCheckIcon, SunIcon, Trash2Icon, UserIcon } from 'lucide-react';
import { useEffect, useState, type FormEvent, type ReactNode } from 'react';
import { route } from 'ziggy-js';

import { ConfirmAction } from '@/components/confirm-action';
import { CopyButton, CopyField } from '@/components/copy-button';
import { Field, InputError } from '@/components/field';
import { PageHeader } from '@/components/page-header';
import { TimeAgo } from '@/components/time';
import { Alert, AlertDescription, AlertTitle } from '@/components/ui/alert';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardDescription, CardFooter, CardHeader, CardTitle } from '@/components/ui/card';
import { Dialog, DialogContent, DialogDescription, DialogFooter, DialogHeader, DialogTitle, DialogTrigger } from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '@/components/ui/select';
import { InputOTP, InputOTPGroup, InputOTPSeparator, InputOTPSlot } from '@/components/ui/input-otp';
import { Switch } from '@/components/ui/switch';
import { ToggleGroup, ToggleGroupItem } from '@/components/ui/toggle-group';
import { useAppearance, type Appearance } from '@/hooks/use-appearance';
import AppLayout from '@/layouts/app-layout';
import { cn } from '@/lib/utils';
import type { ApiToken } from '@/types';

interface Props {
    profile: { name: string; email: string; is_admin: boolean };
    notifications: { mail: boolean; snooze_minutes: number };
    twoFactor: { enabled: boolean; enabled_at: string | null; recovery_codes_left: number; pending: { secret: string; qr: string } | null };
    emailCodes: { enabled: boolean; pending: boolean; email: string };
    passkeys: { id: number; name: string; created_at: string | null; last_used_at: string | null }[];
    identities: { id: number; provider: string; email: string | null; last_login_at: string | null }[];
    confirmed: boolean;
    tokens: ApiToken[];
    projects: { id: string; title: string }[];
    mcp: { enabled: boolean; endpoint: string };
    plainToken: string | null;
    recoveryCodes: string[] | null;
}

const SECTIONS = [
    ['account', 'Account', <UserIcon key="i" />],
    ['security', 'Security', <ShieldCheckIcon key="i" />],
    ['notifications', 'Notifications', <BellIcon key="i" />],
    ['tokens', 'API tokens', <KeyRoundIcon key="i" />],
    ['appearance', 'Appearance', <PaletteIcon key="i" />],
] as const;

type Section = (typeof SECTIONS)[number][0];

export default function Profile(props: Props) {
    const [section, setSection] = useState<Section>(() => {
        const hash = typeof window !== 'undefined' ? window.location.hash.slice(1) : '';
        return (SECTIONS.find(([key]) => key === hash)?.[0] ?? (props.twoFactor.pending ? 'security' : 'account')) as Section;
    });

    useEffect(() => {
        window.history.replaceState(window.history.state, '', `#${section}`);
    }, [section]);

    // A link to another section of this page (#security) switches to it.
    useEffect(() => {
        const onHash = () => {
            const key = SECTIONS.find(([k]) => k === window.location.hash.slice(1))?.[0];
            if (key) setSection(key);
        };
        window.addEventListener('hashchange', onHash);

        return () => window.removeEventListener('hashchange', onHash);
    }, []);

    useEffect(() => {
        if (props.plainToken) setSection('tokens');
        if (props.recoveryCodes || props.twoFactor.pending) setSection('security');
    }, [props.plainToken, props.recoveryCodes, props.twoFactor.pending]);

    return (
        <AppLayout title="Profile" breadcrumbs={[{ title: 'Profile' }]}>
            <PageHeader title="Profile" description="Your account, how you sign in and what Boogle emails you." />
            <div className="flex flex-col gap-8 lg:flex-row">
                <nav className="flex shrink-0 gap-1 overflow-x-auto lg:w-48 lg:flex-col" aria-label="Profile sections">
                    {SECTIONS.map(([key, label, icon]) => (
                        <button
                            key={key}
                            type="button"
                            onClick={() => setSection(key)}
                            aria-current={section === key ? 'page' : undefined}
                            className={cn(
                                'flex h-8 cursor-pointer items-center gap-2 rounded-md px-2.5 text-sm whitespace-nowrap text-muted-foreground transition-colors hover:bg-accent hover:text-foreground [&_svg]:size-4',
                                section === key && 'bg-accent font-medium text-foreground',
                            )}
                        >
                            {icon}
                            {label}
                        </button>
                    ))}
                </nav>
                <div className="min-w-0 flex-1 space-y-6 lg:max-w-2xl">
                    {section === 'account' && <AccountSection profile={props.profile} />}
                    {section === 'security' && (
                        <>
                            <SecuritySection twoFactor={props.twoFactor} recoveryCodes={props.recoveryCodes} />
                            <PasskeysCard passkeys={props.passkeys} confirmed={props.confirmed} />
                            <EmailCodesCard emailCodes={props.emailCodes} />
                            <SignInsCard identities={props.identities} />
                        </>
                    )}
                    {section === 'notifications' && <NotificationsSection notifications={props.notifications} />}
                    {section === 'tokens' && (
                        <TokensSection tokens={props.tokens} projects={props.projects} mcp={props.mcp} plainToken={props.plainToken} isAdmin={props.profile.is_admin} />
                    )}
                    {section === 'appearance' && <AppearanceSection />}
                </div>
            </div>
        </AppLayout>
    );
}

function SaveButton({ processing, children = 'Save', disabled }: { processing: boolean; children?: ReactNode; disabled?: boolean }) {
    return (
        <Button type="submit" disabled={processing || disabled}>
            {processing && <LoaderCircleIcon className="animate-spin" />}
            {children}
        </Button>
    );
}

function AccountSection({ profile }: { profile: Props['profile'] }) {
    const form = useForm({ name: profile.name, email: profile.email });

    const submit = (event: FormEvent) => {
        event.preventDefault();
        form.patch(route('panel.profile.update'), { preserveScroll: true });
    };

    return (
        <form onSubmit={submit}>
            <Card>
                <CardHeader>
                    <CardTitle className="text-sm">Account</CardTitle>
                    <CardDescription className="text-xs">Your name in the history of the exceptions, and the address the alerts go to.</CardDescription>
                </CardHeader>
                <CardContent className="grid gap-6">
                    <Field id="name" label="Name" error={form.errors.name}>
                        <Input id="name" autoComplete="name" value={form.data.name} onChange={(e) => form.setData('name', e.target.value)} />
                    </Field>
                    <Field id="email" label="Email" error={form.errors.email}>
                        <Input id="email" type="email" autoComplete="email" value={form.data.email} onChange={(e) => form.setData('email', e.target.value)} />
                    </Field>
                </CardContent>
                <CardFooter className="justify-end border-t">
                    <SaveButton processing={form.processing} disabled={!form.isDirty} />
                </CardFooter>
            </Card>
        </form>
    );
}

function SecuritySection({ twoFactor, recoveryCodes }: { twoFactor: Props['twoFactor']; recoveryCodes: string[] | null }) {
    const password = useForm({ current_password: '', password: '', password_confirmation: '' });

    const savePassword = (event: FormEvent) => {
        event.preventDefault();
        password.patch(route('panel.profile.password'), { preserveScroll: true, onSuccess: () => password.reset() });
    };

    return (
        <>
            <form onSubmit={savePassword}>
                <Card>
                    <CardHeader>
                        <CardTitle className="text-sm">Password</CardTitle>
                        <CardDescription className="text-xs">At least 8 characters with upper and lower case letters, a number and a symbol.</CardDescription>
                    </CardHeader>
                    <CardContent className="grid gap-6">
                        <Field id="current_password" label="Current password" error={password.errors.current_password}>
                            <Input
                                id="current_password"
                                type="password"
                                autoComplete="current-password"
                                value={password.data.current_password}
                                onChange={(e) => password.setData('current_password', e.target.value)}
                            />
                        </Field>
                        <div className="grid gap-6 sm:grid-cols-2">
                            <Field id="password" label="New password" error={password.errors.password}>
                                <Input id="password" type="password" autoComplete="new-password" value={password.data.password} onChange={(e) => password.setData('password', e.target.value)} />
                            </Field>
                            <Field id="password_confirmation" label="Confirm it" error={password.errors.password_confirmation}>
                                <Input
                                    id="password_confirmation"
                                    type="password"
                                    autoComplete="new-password"
                                    value={password.data.password_confirmation}
                                    onChange={(e) => password.setData('password_confirmation', e.target.value)}
                                />
                            </Field>
                        </div>
                    </CardContent>
                    <CardFooter className="justify-end border-t">
                        <SaveButton processing={password.processing}>Update the password</SaveButton>
                    </CardFooter>
                </Card>
            </form>

            <TwoFactorCard twoFactor={twoFactor} recoveryCodes={recoveryCodes} />
        </>
    );
}

function TwoFactorCard({ twoFactor, recoveryCodes }: { twoFactor: Props['twoFactor']; recoveryCodes: string[] | null }) {
    const confirm = useForm({ code: '' });
    const [starting, setStarting] = useState(false);

    const submitCode = (event?: FormEvent) => {
        event?.preventDefault();
        confirm.post(route('panel.profile.two-factor.confirm'), { preserveScroll: true, onError: () => confirm.reset('code') });
    };

    return (
        <Card>
            <CardHeader>
                <CardTitle className="flex items-center gap-2 text-sm">
                    Two-factor authentication
                    {twoFactor.enabled ? <Badge variant="success">On</Badge> : <Badge variant="secondary">Off</Badge>}
                </CardTitle>
                <CardDescription className="text-xs">
                    A code from an authenticator app (1Password, Google Authenticator, Authy…) on top of the password.
                    {twoFactor.enabled && twoFactor.enabled_at && (
                        <>
                            {' '}
                            On since <TimeAgo value={twoFactor.enabled_at} />.
                        </>
                    )}
                </CardDescription>
            </CardHeader>
            <CardContent className="space-y-5">
                {recoveryCodes && (
                    <Alert variant="warning">
                        <ShieldCheckIcon />
                        <AlertTitle>Save these recovery codes</AlertTitle>
                        <AlertDescription>
                            <p>Each one signs you in once if you lose the phone. They are shown only now.</p>
                            <div className="mt-2 grid w-full grid-cols-2 gap-x-6 gap-y-1 rounded-md border bg-background/70 p-3 font-mono text-sm text-foreground">
                                {recoveryCodes.map((code) => (
                                    <span key={code}>{code}</span>
                                ))}
                            </div>
                            <CopyButton value={recoveryCodes.join('\n')} label="Copy the codes" className="mt-2" />
                        </AlertDescription>
                    </Alert>
                )}

                {!twoFactor.enabled && twoFactor.pending && (
                    <div className="grid gap-5 rounded-lg border p-4 sm:grid-cols-[auto_1fr]">
                        <div
                            className="size-44 rounded-md border bg-white p-2 [&_svg]:size-full"
                            // The QR code is an SVG drawn by the server from the secret.
                            dangerouslySetInnerHTML={{ __html: twoFactor.pending.qr }}
                        />
                        <form onSubmit={submitCode} className="space-y-4">
                            <div className="space-y-1.5 text-xs">
                                <p className="text-muted-foreground">Scan the code, or type this key in the app:</p>
                                <CopyField value={twoFactor.pending.secret} />
                            </div>
                            <div className="space-y-1.5">
                                <p className="text-sm font-medium">Then enter the 6 digits it shows</p>
                                <InputOTP maxLength={6} pattern={REGEXP_ONLY_DIGITS} value={confirm.data.code} onChange={(v) => confirm.setData('code', v)}>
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
                                <InputError message={confirm.errors.code} />
                            </div>
                            <div className="flex gap-2">
                                <SaveButton processing={confirm.processing} disabled={confirm.data.code.length !== 6}>
                                    Turn it on
                                </SaveButton>
                                <Button type="button" variant="ghost" onClick={() => router.delete(route('panel.profile.two-factor.cancel'), { preserveScroll: true })}>
                                    Cancel
                                </Button>
                            </div>
                        </form>
                    </div>
                )}

                {!twoFactor.enabled && !twoFactor.pending && (
                    <Button
                        disabled={starting}
                        onClick={() => router.post(route('panel.profile.two-factor.enable'), {}, { preserveScroll: true, onStart: () => setStarting(true), onFinish: () => setStarting(false) })}
                    >
                        {starting && <LoaderCircleIcon className="animate-spin" />}
                        Set up two-factor authentication
                    </Button>
                )}

                {twoFactor.enabled && (
                    <div className="flex flex-wrap items-center gap-2">
                        <span className="mr-auto text-sm text-muted-foreground">
                            {twoFactor.recovery_codes_left} {twoFactor.recovery_codes_left === 1 ? 'recovery code' : 'recovery codes'} left
                        </span>
                        <PasswordAction
                            href={route('panel.profile.two-factor.recovery-codes')}
                            method="post"
                            title="New recovery codes"
                            description="The current ones stop working."
                            confirm="Make new codes"
                            trigger={<Button variant="outline">New recovery codes</Button>}
                        />
                        <PasswordAction
                            href={route('panel.profile.two-factor.disable')}
                            method="delete"
                            title="Turn off two-factor authentication?"
                            description="Your password alone will sign you in."
                            confirm="Turn it off"
                            destructive
                            trigger={<Button variant="outline">Turn it off</Button>}
                        />
                    </div>
                )}
            </CardContent>
        </Card>
    );
}

/** A sensitive action that asks for the password first. */
function PasswordAction({
    href,
    method,
    title,
    description,
    confirm,
    trigger,
    destructive = false,
}: {
    href: string;
    method: 'post' | 'delete';
    title: string;
    description: string;
    confirm: string;
    trigger: ReactNode;
    destructive?: boolean;
}) {
    const [open, setOpen] = useState(false);
    const form = useForm({ password: '' });

    const submit = (event: FormEvent) => {
        event.preventDefault();
        form.submit(method, href, { preserveScroll: true, onSuccess: () => (setOpen(false), form.reset()) });
    };

    return (
        <Dialog open={open} onOpenChange={(o) => (setOpen(o), o || form.reset())}>
            <DialogTrigger asChild>{trigger}</DialogTrigger>
            <DialogContent className="sm:max-w-md">
                <form onSubmit={submit} className="grid gap-5">
                    <DialogHeader>
                        <DialogTitle>{title}</DialogTitle>
                        <DialogDescription>{description} Confirm with your password.</DialogDescription>
                    </DialogHeader>
                    <Field id="confirm_password" label="Password" error={form.errors.password}>
                        <Input id="confirm_password" type="password" autoFocus autoComplete="current-password" value={form.data.password} onChange={(e) => form.setData('password', e.target.value)} />
                    </Field>
                    <DialogFooter>
                        <Button type="button" variant="outline" onClick={() => setOpen(false)}>
                            Cancel
                        </Button>
                        <Button type="submit" variant={destructive ? 'destructive' : 'default'} disabled={form.processing || !form.data.password}>
                            {form.processing && <LoaderCircleIcon className="animate-spin" />}
                            {confirm}
                        </Button>
                    </DialogFooter>
                </form>
            </DialogContent>
        </Dialog>
    );
}

function NotificationsSection({ notifications }: { notifications: Props['notifications'] }) {
    const form = useForm({ mail: notifications.mail, snooze_minutes: notifications.snooze_minutes });

    const submit = (event: FormEvent) => {
        event.preventDefault();
        form.patch(route('panel.profile.notifications'), { preserveScroll: true });
    };

    return (
        <form onSubmit={submit}>
            <Card>
                <CardHeader>
                    <CardTitle className="text-sm">Email notifications</CardTitle>
                    <CardDescription className="text-xs">For the projects you are a member of, directly or through a group.</CardDescription>
                </CardHeader>
                <CardContent className="grid gap-6">
                    <div className="flex items-start justify-between gap-4 rounded-lg border p-4">
                        <div>
                            <label htmlFor="mail" className="text-sm font-medium">
                                Email me
                            </label>
                            <p className="mt-0.5 text-xs text-muted-foreground">New and repeated exceptions, outages and recoveries.</p>
                        </div>
                        <Switch id="mail" checked={form.data.mail} onCheckedChange={(v) => form.setData('mail', v)} />
                    </div>
                    <Field
                        id="snooze_minutes"
                        label="One email per error every"
                        error={form.errors.snooze_minutes}
                        hint="When the same error keeps coming, you get one digest per window with how many times it happened. From 1 to 1440 minutes."
                    >
                        <div className="flex items-center gap-2">
                            <Input
                                id="snooze_minutes"
                                type="number"
                                min={1}
                                max={1440}
                                className="w-28"
                                value={form.data.snooze_minutes}
                                onChange={(e) => form.setData('snooze_minutes', Number(e.target.value))}
                                disabled={!form.data.mail}
                            />
                            <span className="text-sm text-muted-foreground">minutes</span>
                        </div>
                    </Field>
                </CardContent>
                <CardFooter className="justify-end border-t">
                    <SaveButton processing={form.processing} disabled={!form.isDirty} />
                </CardFooter>
            </Card>
        </form>
    );
}

const ACCESS: Record<ApiToken['access'], string> = {
    full: 'Everything',
    mcp: 'MCP',
    project: 'MCP · one project',
};

function TokensSection({
    tokens,
    projects,
    mcp,
    plainToken,
    isAdmin,
}: {
    tokens: Props['tokens'];
    projects: Props['projects'];
    mcp: Props['mcp'];
    plainToken: string | null;
    isAdmin: boolean;
}) {
    const form = useForm<{ token_name: string; access: ApiToken['access']; project_id: string }>({ token_name: '', access: 'full', project_id: '' });

    const submit = (event: FormEvent) => {
        event.preventDefault();
        form.post(route('panel.profile.api-tokens.store'), { preserveScroll: true, onSuccess: () => form.reset() });
    };

    return (
        <Card>
            <CardHeader>
                <CardTitle className="text-sm">API tokens</CardTitle>
                <CardDescription className="text-xs">
                    Bearer tokens for the admin API (<span className="font-mono">/api/admin</span>)
                    {mcp.enabled && (
                        <>
                            {' '}
                            and for AI clients, through the MCP server (<span className="font-mono">{new URL(mcp.endpoint).pathname}</span>)
                        </>
                    )}
                    .{!isAdmin && ' The admin API answers administrators only.'} A token never reaches more than you do.
                </CardDescription>
            </CardHeader>
            <CardContent className="space-y-5">
                {plainToken && (
                    <Alert variant="warning">
                        <KeyRoundIcon />
                        <AlertTitle>Copy the new token now</AlertTitle>
                        <AlertDescription className="w-full">
                            <p>It is shown only once.</p>
                            <CopyField value={plainToken} className="mt-1 w-full" />
                        </AlertDescription>
                    </Alert>
                )}
                <form onSubmit={submit} className="space-y-2">
                    <div className="flex items-start gap-2">
                        <div className="flex-1">
                            <Input value={form.data.token_name} onChange={(e) => form.setData('token_name', e.target.value)} placeholder="Token name, e.g. CI pipeline" aria-label="Token name" />
                            <InputError message={form.errors.token_name} className="mt-1.5" />
                        </div>
                        <SaveButton processing={form.processing} disabled={!form.data.token_name.trim() || (form.data.access === 'project' && !form.data.project_id)}>
                            Create token
                        </SaveButton>
                    </div>
                    {mcp.enabled && (
                        <div className="grid gap-2 sm:grid-cols-2">
                            <div>
                                <Select value={form.data.access} onValueChange={(value) => form.setData('access', value as ApiToken['access'])}>
                                    <SelectTrigger className="w-full" aria-label="What the token opens">
                                        <SelectValue />
                                    </SelectTrigger>
                                    <SelectContent>
                                        <SelectItem value="full">Everything: admin API and MCP</SelectItem>
                                        <SelectItem value="mcp">MCP only, every project I can open</SelectItem>
                                        <SelectItem value="project" disabled={projects.length === 0}>
                                            MCP only, one project
                                        </SelectItem>
                                    </SelectContent>
                                </Select>
                                <InputError message={form.errors.access} className="mt-1.5" />
                            </div>
                            {form.data.access === 'project' && (
                                <div>
                                    <Select value={form.data.project_id} onValueChange={(value) => form.setData('project_id', value)}>
                                        <SelectTrigger className="w-full" aria-label="Project">
                                            <SelectValue placeholder="Choose the project" />
                                        </SelectTrigger>
                                        <SelectContent>
                                            {projects.map((project) => (
                                                <SelectItem key={project.id} value={project.id}>
                                                    {project.title}
                                                </SelectItem>
                                            ))}
                                        </SelectContent>
                                    </Select>
                                    <InputError message={form.errors.project_id} className="mt-1.5" />
                                </div>
                            )}
                        </div>
                    )}
                </form>
                {tokens.length === 0 ? (
                    <p className="text-sm text-muted-foreground">No tokens yet.</p>
                ) : (
                    <ul className="divide-y rounded-lg border">
                        {tokens.map((token) => (
                            <li key={token.id} className="flex items-center gap-3 px-4 py-3">
                                <KeyRoundIcon className="size-4 text-muted-foreground" />
                                <div className="min-w-0 flex-1">
                                    <p className="flex items-center gap-2 text-sm font-medium">
                                        <span className="truncate">{token.name}</span>
                                        <Badge variant={token.access === 'full' ? 'secondary' : 'brand'}>
                                            {token.access === 'project' && token.project ? `MCP · ${token.project}` : ACCESS[token.access]}
                                        </Badge>
                                    </p>
                                    <p className="text-xs text-muted-foreground">
                                        Created <TimeAgo value={token.created_at} /> · {token.last_used_at ? <>last used <TimeAgo value={token.last_used_at} /></> : 'never used'}
                                    </p>
                                </div>
                                <ConfirmAction
                                    href={route('panel.profile.api-tokens.destroy', token.id)}
                                    destructive
                                    title={`Revoke “${token.name}”?`}
                                    description="Whatever uses it stops working right away."
                                    confirm="Revoke"
                                    trigger={
                                        <Button variant="ghost" size="icon-xs" className="hover:text-destructive" aria-label={`Revoke ${token.name}`}>
                                            <Trash2Icon />
                                        </Button>
                                    }
                                />
                            </li>
                        ))}
                    </ul>
                )}
            </CardContent>
        </Card>
    );
}

function AppearanceSection() {
    const { appearance, setAppearance } = useAppearance();

    return (
        <Card>
            <CardHeader>
                <CardTitle className="text-sm">Appearance</CardTitle>
                <CardDescription className="text-xs">Remembered in this browser.</CardDescription>
            </CardHeader>
            <CardContent>
                <ToggleGroup type="single" value={appearance} onValueChange={(v) => v && setAppearance(v as Appearance)}>
                    <ToggleGroupItem value="light">
                        <SunIcon />
                        Light
                    </ToggleGroupItem>
                    <ToggleGroupItem value="dark">
                        <MoonIcon />
                        Dark
                    </ToggleGroupItem>
                    <ToggleGroupItem value="system">
                        <MonitorIcon />
                        System
                    </ToggleGroupItem>
                </ToggleGroup>
                <p className="mt-4 text-xs text-muted-foreground">Dates and times are shown in this browser’s time zone ({Intl.DateTimeFormat().resolvedOptions().timeZone}).</p>
            </CardContent>
        </Card>
    );
}

function PasskeysCard({ passkeys, confirmed }: { passkeys: Props['passkeys']; confirmed: boolean }) {
    const [name, setName] = useState('');
    const passkey = usePasskeyRegister({
        onSuccess: () => {
            setName('');
            router.reload({ only: ['passkeys'] });
        },
    });

    return (
        <Card>
            <CardHeader>
                <CardTitle className="flex items-center gap-2 text-sm">
                    <FingerprintIcon className="size-4" />
                    Passkeys and security keys
                    {passkeys.length > 0 && <Badge variant="secondary">{passkeys.length}</Badge>}
                </CardTitle>
                <CardDescription className="text-xs">
                    Sign in with your fingerprint, your face or a security key instead of the password, and use them as the second factor after it. A passkey cannot be phished.
                </CardDescription>
            </CardHeader>
            <CardContent className="space-y-4">
                {passkeys.length > 0 && (
                    <ul className="divide-y rounded-md border">
                        {passkeys.map((item) => (
                            <li key={item.id} className="flex items-center justify-between gap-3 px-3 py-2.5 text-sm">
                                <div className="min-w-0">
                                    <p className="truncate font-medium">{item.name}</p>
                                    <p className="text-xs text-muted-foreground">
                                        {item.last_used_at ? (
                                            <>
                                                Last used <TimeAgo value={item.last_used_at} />
                                            </>
                                        ) : (
                                            'Never used yet'
                                        )}
                                    </p>
                                </div>
                                {confirmed && (
                                    <ConfirmAction
                                        trigger={
                                            <Button variant="ghost" size="icon" aria-label={`Remove ${item.name}`}>
                                                <Trash2Icon />
                                            </Button>
                                        }
                                        title={`Remove “${item.name}”?`}
                                        description="It will no longer sign you in, nor work as your second factor."
                                        confirm="Remove"
                                        destructive
                                        href={`/user/passkeys/${item.id}`}
                                    />
                                )}
                            </li>
                        ))}
                    </ul>
                )}
                {!passkey.isSupported ? (
                    <p className="text-xs text-muted-foreground">This browser cannot create passkeys.</p>
                ) : confirmed ? (
                    <form
                        className="flex flex-wrap items-end gap-2"
                        onSubmit={(event) => {
                            event.preventDefault();
                            void passkey.register(name.trim() || 'Passkey');
                        }}
                    >
                        <Field id="passkey_name" label="Name" className="min-w-48 flex-1">
                            <Input id="passkey_name" placeholder="MacBook, iPhone, YubiKey…" maxLength={255} value={name} onChange={(e) => setName(e.target.value)} />
                        </Field>
                        <Button type="submit" disabled={passkey.isLoading}>
                            {passkey.isLoading ? <LoaderCircleIcon className="animate-spin" /> : <PlusIcon />}
                            Add a passkey
                        </Button>
                        <InputError message={passkey.error ?? undefined} className="basis-full" />
                    </form>
                ) : (
                    <Button variant="outline" asChild>
                        <a href={route('password.confirm')}>
                            <ShieldCheckIcon />
                            Confirm it is you to manage passkeys
                        </a>
                    </Button>
                )}
            </CardContent>
        </Card>
    );
}

function EmailCodesCard({ emailCodes }: { emailCodes: Props['emailCodes'] }) {
    const form = useForm({ code: '' });

    return (
        <Card>
            <CardHeader>
                <CardTitle className="flex items-center gap-2 text-sm">
                    <MailIcon className="size-4" />
                    Codes by email
                    {emailCodes.enabled && <Badge>On</Badge>}
                </CardTitle>
                <CardDescription className="text-xs">A 6-digit code sent to {emailCodes.email} after the password: the second factor for whoever has no authenticator app at hand.</CardDescription>
            </CardHeader>
            <CardContent className="space-y-4">
                {emailCodes.enabled ? (
                    <PasswordAction
                        href={route('panel.profile.email-codes.disable')}
                        method="delete"
                        title="Turn off codes by email?"
                        description="You will no longer be asked for a code by email after your password."
                        confirm="Turn off"
                        destructive
                        trigger={<Button variant="outline">Turn off</Button>}
                    />
                ) : emailCodes.pending ? (
                    <form
                        className="flex flex-wrap items-end gap-2"
                        onSubmit={(event) => {
                            event.preventDefault();
                            form.put(route('panel.profile.email-codes.enable'), { preserveScroll: true, onSuccess: () => form.reset() });
                        }}
                    >
                        <Field id="email_code" label="Code from the email" error={form.errors.code} className="w-48">
                            <Input id="email_code" inputMode="numeric" autoComplete="one-time-code" maxLength={12} value={form.data.code} onChange={(e) => form.setData('code', e.target.value)} />
                        </Field>
                        <SaveButton processing={form.processing}>Turn on</SaveButton>
                        <Button type="button" variant="ghost" onClick={() => router.post(route('panel.profile.email-codes.send'), {}, { preserveScroll: true })}>
                            Send a new code
                        </Button>
                    </form>
                ) : (
                    <Button variant="outline" onClick={() => router.post(route('panel.profile.email-codes.send'), {}, { preserveScroll: true })}>
                        <MailIcon />
                        Send me a code to turn them on
                    </Button>
                )}
            </CardContent>
        </Card>
    );
}

function SignInsCard({ identities }: { identities: Props['identities'] }) {
    if (identities.length === 0) {
        return null;
    }

    return (
        <Card>
            <CardHeader>
                <CardTitle className="flex items-center gap-2 text-sm">
                    <Building2Icon className="size-4" />
                    Single sign-on
                </CardTitle>
                <CardDescription className="text-xs">The accounts of your organisation that sign you in to Boogle.</CardDescription>
            </CardHeader>
            <CardContent>
                <ul className="divide-y rounded-md border">
                    {identities.map((identity) => (
                        <li key={identity.id} className="flex items-center justify-between gap-3 px-3 py-2.5 text-sm">
                            <div className="min-w-0">
                                <p className="truncate font-medium">{identity.provider}</p>
                                <p className="truncate text-xs text-muted-foreground">
                                    {identity.email ?? '—'}
                                    {identity.last_login_at && (
                                        <>
                                            {' · last sign-in '}
                                            <TimeAgo value={identity.last_login_at} />
                                        </>
                                    )}
                                </p>
                            </div>
                            <ConfirmAction
                                trigger={
                                    <Button variant="ghost" size="icon" aria-label={`Untie ${identity.provider}`}>
                                        <Trash2Icon />
                                    </Button>
                                }
                                title={`Untie ${identity.provider}?`}
                                description="It will no longer sign you in until you sign in with it again."
                                confirm="Untie"
                                destructive
                                href={route('panel.profile.identities.destroy', identity.id)}
                            />
                        </li>
                    ))}
                </ul>
            </CardContent>
        </Card>
    );
}
