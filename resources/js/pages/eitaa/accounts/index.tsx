import { Form, Head, Link } from '@inertiajs/react';
import {
    KeyRound,
    MessageSquare,
    RefreshCw,
    Smartphone,
    Trash2,
    UserRound,
    UsersRound,
} from 'lucide-react';
import EitaaAccountController from '@/actions/App/Http/Controllers/Eitaa/EitaaAccountController';
import EitaaAccountLoginController from '@/actions/App/Http/Controllers/Eitaa/EitaaAccountLoginController';
import InputError from '@/components/input-error';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { index as accountsIndex } from '@/routes/eitaa/accounts';
import { index as contactsIndex } from '@/routes/eitaa/accounts/contacts';
import { index as conversationsIndex } from '@/routes/eitaa/accounts/conversations';
import type { EitaaAccount, EitaaLoginAttempt } from '@/types';

type Props = {
    accounts: EitaaAccount[];
    loginAttempts: EitaaLoginAttempt[];
};

export default function EitaaAccounts({ accounts, loginAttempts }: Props) {
    return (
        <>
            <Head title="Eitaa accounts" />

            <div className="flex flex-1 flex-col gap-6 p-4">
                <div className="flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
                    <div>
                        <h1 className="text-2xl font-semibold tracking-normal">
                            Eitaa accounts
                        </h1>
                        <p className="text-sm text-muted-foreground">
                            Connect phone numbers, sync contacts, and open user
                            conversations.
                        </p>
                    </div>
                </div>

                <div className="grid gap-4 lg:grid-cols-[minmax(280px,360px)_1fr]">
                    <section className="rounded-lg border bg-card p-4">
                        <div className="mb-4 flex items-center gap-2">
                            <Smartphone className="size-4" />
                            <h2 className="font-medium">Add account</h2>
                        </div>

                        <Form
                            {...EitaaAccountLoginController.store.form()}
                            className="space-y-4"
                        >
                            {({ processing, errors }) => (
                                <>
                                    <div className="grid gap-2">
                                        <Label htmlFor="phone">Phone</Label>
                                        <Input
                                            id="phone"
                                            name="phone"
                                            placeholder="09123456789"
                                            autoComplete="tel"
                                        />
                                        <InputError message={errors.phone} />
                                    </div>

                                    <Button
                                        type="submit"
                                        disabled={processing}
                                        className="w-full"
                                    >
                                        <KeyRound className="size-4" />
                                        Request code
                                    </Button>
                                </>
                            )}
                        </Form>

                        {loginAttempts.length > 0 && (
                            <div className="mt-6 space-y-4">
                                <h3 className="text-sm font-medium">
                                    Pending logins
                                </h3>

                                {loginAttempts.map((attempt) => (
                                    <div
                                        key={attempt.id}
                                        className="space-y-3 rounded-lg border p-3"
                                    >
                                        <div className="flex items-center justify-between gap-3">
                                            <div className="min-w-0">
                                                <p className="truncate text-sm font-medium">
                                                    {attempt.phone}
                                                </p>
                                                <p className="text-xs text-muted-foreground">
                                                    Expires{' '}
                                                    {new Date(
                                                        attempt.expires_at,
                                                    ).toLocaleTimeString()}
                                                </p>
                                            </div>
                                            <Badge variant="outline">
                                                {attempt.status ===
                                                'signup_required'
                                                    ? 'Signup'
                                                    : 'Code'}
                                            </Badge>
                                        </div>

                                        {attempt.status ===
                                        'signup_required' ? (
                                            <SignupAttemptForm
                                                attempt={attempt}
                                            />
                                        ) : (
                                            <VerifyAttemptForm
                                                attempt={attempt}
                                            />
                                        )}
                                    </div>
                                ))}
                            </div>
                        )}
                    </section>

                    <section className="min-w-0 rounded-lg border bg-card">
                        <div className="border-b p-4">
                            <div className="flex items-center gap-2">
                                <UsersRound className="size-4" />
                                <h2 className="font-medium">
                                    Connected accounts
                                </h2>
                            </div>
                        </div>

                        {accounts.length === 0 ? (
                            <div className="p-8 text-center text-sm text-muted-foreground">
                                No Eitaa accounts connected yet.
                            </div>
                        ) : (
                            <div className="divide-y">
                                {accounts.map((account) => (
                                    <div
                                        key={account.id}
                                        className="flex flex-col gap-4 p-4 xl:flex-row xl:items-center xl:justify-between"
                                    >
                                        <div className="min-w-0">
                                            <div className="flex flex-wrap items-center gap-2">
                                                <UserRound className="size-4 text-muted-foreground" />
                                                <h3 className="truncate font-medium">
                                                    {account.display_name}
                                                </h3>
                                                <Badge variant="secondary">
                                                    {account.status}
                                                </Badge>
                                            </div>
                                            <div className="mt-2 flex flex-wrap gap-x-4 gap-y-1 text-sm text-muted-foreground">
                                                <span>{account.phone}</span>
                                                <span>
                                                    {account.contacts_count}{' '}
                                                    contacts
                                                </span>
                                                <span>
                                                    {
                                                        account.conversations_count
                                                    }{' '}
                                                    conversations
                                                </span>
                                            </div>
                                        </div>

                                        <div className="flex flex-wrap items-center gap-2">
                                            <Button
                                                variant="outline"
                                                size="sm"
                                                asChild
                                            >
                                                <Link
                                                    href={contactsIndex(
                                                        account.id,
                                                    )}
                                                >
                                                    <UsersRound className="size-4" />
                                                    Contacts
                                                </Link>
                                            </Button>
                                            <Button
                                                variant="outline"
                                                size="sm"
                                                asChild
                                            >
                                                <Link
                                                    href={conversationsIndex(
                                                        account.id,
                                                    )}
                                                >
                                                    <MessageSquare className="size-4" />
                                                    Messages
                                                </Link>
                                            </Button>
                                            <Form
                                                {...EitaaAccountController.destroy.form(
                                                    account.id,
                                                )}
                                            >
                                                {({ processing }) => (
                                                    <Button
                                                        variant="ghost"
                                                        size="icon"
                                                        disabled={processing}
                                                        aria-label="Remove account"
                                                    >
                                                        <Trash2 className="size-4" />
                                                    </Button>
                                                )}
                                            </Form>
                                        </div>
                                    </div>
                                ))}
                            </div>
                        )}
                    </section>
                </div>
            </div>
        </>
    );
}

function VerifyAttemptForm({ attempt }: { attempt: EitaaLoginAttempt }) {
    return (
        <Form {...EitaaAccountLoginController.verify.form(attempt.id)}>
            {({ processing, errors }) => (
                <div className="grid gap-3">
                    <div className="grid gap-2">
                        <Label htmlFor={`code-${attempt.id}`}>Code</Label>
                        <Input
                            id={`code-${attempt.id}`}
                            name="code"
                            inputMode="numeric"
                            autoComplete="one-time-code"
                        />
                        <InputError message={errors.code} />
                    </div>
                    <Button type="submit" disabled={processing} size="sm">
                        <RefreshCw className="size-4" />
                        Verify
                    </Button>
                </div>
            )}
        </Form>
    );
}

function SignupAttemptForm({ attempt }: { attempt: EitaaLoginAttempt }) {
    return (
        <Form {...EitaaAccountLoginController.signup.form(attempt.id)}>
            {({ processing, errors }) => (
                <div className="grid gap-3">
                    <div className="grid gap-2">
                        <Label htmlFor={`signup-code-${attempt.id}`}>
                            Code
                        </Label>
                        <Input
                            id={`signup-code-${attempt.id}`}
                            name="code"
                            inputMode="numeric"
                            autoComplete="one-time-code"
                        />
                        <InputError message={errors.code} />
                    </div>
                    <div className="grid gap-2 sm:grid-cols-2">
                        <div className="grid gap-2">
                            <Label htmlFor={`first-name-${attempt.id}`}>
                                First name
                            </Label>
                            <Input
                                id={`first-name-${attempt.id}`}
                                name="first_name"
                            />
                            <InputError message={errors.first_name} />
                        </div>
                        <div className="grid gap-2">
                            <Label htmlFor={`last-name-${attempt.id}`}>
                                Last name
                            </Label>
                            <Input
                                id={`last-name-${attempt.id}`}
                                name="last_name"
                            />
                            <InputError message={errors.last_name} />
                        </div>
                    </div>
                    <Button type="submit" disabled={processing} size="sm">
                        <KeyRound className="size-4" />
                        Complete signup
                    </Button>
                </div>
            )}
        </Form>
    );
}

EitaaAccounts.layout = {
    breadcrumbs: [
        {
            title: 'Eitaa accounts',
            href: accountsIndex(),
        },
    ],
};
