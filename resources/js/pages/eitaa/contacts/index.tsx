import { Form, Head, Link } from '@inertiajs/react';
import { ArrowLeft, MessageSquare, RefreshCw, UserRound } from 'lucide-react';
import EitaaContactController from '@/actions/App/Http/Controllers/Eitaa/EitaaContactController';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { index as accountsIndex } from '@/routes/eitaa/accounts';
import { index as conversationsIndex } from '@/routes/eitaa/accounts/conversations';
import { index as contactsIndex } from '@/routes/eitaa/accounts/contacts';
import type { EitaaContact } from '@/types';

type Props = {
    account: {
        id: number;
        display_name: string;
        phone: string;
        contacts_synced_at: string | null;
    };
    contacts: EitaaContact[];
};

export default function EitaaContacts({ account, contacts }: Props) {
    return (
        <>
            <Head title={`${account.display_name} contacts`} />

            <div className="flex flex-1 flex-col gap-6 p-4">
                <div className="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                    <div>
                        <div className="mb-2 flex items-center gap-2">
                            <Button variant="ghost" size="sm" asChild>
                                <Link href={accountsIndex()}>
                                    <ArrowLeft className="size-4" />
                                    Accounts
                                </Link>
                            </Button>
                        </div>
                        <h1 className="text-2xl font-semibold tracking-normal">
                            {account.display_name}
                        </h1>
                        <p className="text-sm text-muted-foreground">
                            {account.phone}
                            {account.contacts_synced_at
                                ? ` · synced ${new Date(account.contacts_synced_at).toLocaleString()}`
                                : ''}
                        </p>
                    </div>

                    <div className="flex flex-wrap gap-2">
                        <Form {...EitaaContactController.sync.form(account.id)}>
                            {({ processing }) => (
                                <Button disabled={processing}>
                                    <RefreshCw className="size-4" />
                                    Sync contacts
                                </Button>
                            )}
                        </Form>
                        <Button variant="outline" asChild>
                            <Link href={conversationsIndex(account.id)}>
                                <MessageSquare className="size-4" />
                                Messages
                            </Link>
                        </Button>
                    </div>
                </div>

                <section className="rounded-lg border bg-card">
                    {contacts.length === 0 ? (
                        <div className="p-8 text-center text-sm text-muted-foreground">
                            No contacts cached for this account.
                        </div>
                    ) : (
                        <div className="divide-y">
                            {contacts.map((contact) => (
                                <div
                                    key={contact.id}
                                    className="flex flex-col gap-3 p-4 sm:flex-row sm:items-center sm:justify-between"
                                >
                                    <div className="flex min-w-0 items-center gap-3">
                                        <div className="flex size-10 shrink-0 items-center justify-center rounded-lg bg-muted">
                                            <UserRound className="size-5 text-muted-foreground" />
                                        </div>
                                        <div className="min-w-0">
                                            <p className="truncate font-medium">
                                                {contact.display_name}
                                            </p>
                                            <p className="truncate text-sm text-muted-foreground">
                                                {contact.username
                                                    ? `@${contact.username}`
                                                    : contact.phone ||
                                                      contact.eitaa_user_id}
                                            </p>
                                        </div>
                                    </div>
                                    <div className="flex flex-wrap gap-2">
                                        {contact.is_contact && (
                                            <Badge variant="secondary">
                                                Contact
                                            </Badge>
                                        )}
                                        {contact.is_mutual_contact && (
                                            <Badge variant="outline">
                                                Mutual
                                            </Badge>
                                        )}
                                    </div>
                                </div>
                            ))}
                        </div>
                    )}
                </section>
            </div>
        </>
    );
}

EitaaContacts.layout = {
    breadcrumbs: [
        {
            title: 'Eitaa accounts',
            href: accountsIndex(),
        },
        {
            title: 'Contacts',
            href: contactsIndex.url({ eitaaAccount: ':account' }),
        },
    ],
};
