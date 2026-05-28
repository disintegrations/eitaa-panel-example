import { Form, Head, Link } from '@inertiajs/react';
import {
    ArrowLeft,
    MessageSquare,
    RefreshCw,
    Search,
    Send,
    UserPlus,
} from 'lucide-react';
import EitaaConversationController from '@/actions/App/Http/Controllers/Eitaa/EitaaConversationController';
import InputError from '@/components/input-error';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { index as accountsIndex } from '@/routes/eitaa/accounts';
import { index as conversationsIndex } from '@/routes/eitaa/accounts/conversations';
import { show as conversationShow } from '@/routes/eitaa/conversations';
import type { EitaaConversation } from '@/types';

type Props = {
    account: {
        id: number;
        display_name: string;
        phone: string;
        dialogs_synced_at: string | null;
    };
    conversations: EitaaConversation[];
};

export default function EitaaConversations({ account, conversations }: Props) {
    return (
        <>
            <Head title={`${account.display_name} messages`} />

            <div className="flex flex-1 flex-col gap-6 p-4">
                <div className="flex flex-col gap-3 xl:flex-row xl:items-start xl:justify-between">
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
                            {account.dialogs_synced_at
                                ? ` · synced ${new Date(account.dialogs_synced_at).toLocaleString()}`
                                : ''}
                        </p>
                    </div>

                    <Form
                        {...EitaaConversationController.syncDialogs.form(
                            account.id,
                        )}
                    >
                        {({ processing }) => (
                            <Button disabled={processing}>
                                <RefreshCw className="size-4" />
                                Sync dialogs
                            </Button>
                        )}
                    </Form>
                </div>

                <div className="grid gap-4 lg:grid-cols-[minmax(280px,360px)_1fr]">
                    <section className="rounded-lg border bg-card p-4">
                        <div className="mb-4 flex items-center gap-2">
                            <UserPlus className="size-4" />
                            <h2 className="font-medium">New chat</h2>
                        </div>

                        <Form
                            {...EitaaConversationController.store.form(
                                account.id,
                            )}
                            className="space-y-4"
                        >
                            {({ processing, errors }) => (
                                <>
                                    <div className="grid gap-2">
                                        <Label htmlFor="mode">Lookup</Label>
                                        <select
                                            id="mode"
                                            name="mode"
                                            defaultValue="username"
                                            className="h-9 rounded-md border border-input bg-background px-3 text-sm shadow-xs transition-[color,box-shadow] outline-none focus-visible:border-ring focus-visible:ring-[3px] focus-visible:ring-ring/50"
                                        >
                                            <option value="username">
                                                Username
                                            </option>
                                            <option value="phone">Phone</option>
                                        </select>
                                        <InputError message={errors.mode} />
                                    </div>

                                    <div className="grid gap-2">
                                        <Label htmlFor="identifier">
                                            Username or phone
                                        </Label>
                                        <Input
                                            id="identifier"
                                            name="identifier"
                                            placeholder="@username or 09123456789"
                                        />
                                        <InputError
                                            message={errors.identifier}
                                        />
                                    </div>

                                    <Button
                                        type="submit"
                                        disabled={processing}
                                        className="w-full"
                                    >
                                        <Search className="size-4" />
                                        Open chat
                                    </Button>
                                </>
                            )}
                        </Form>
                    </section>

                    <section className="min-w-0 rounded-lg border bg-card">
                        {conversations.length === 0 ? (
                            <div className="p-8 text-center text-sm text-muted-foreground">
                                No conversations cached for this account.
                            </div>
                        ) : (
                            <div className="divide-y">
                                {conversations.map((conversation) => (
                                    <Link
                                        key={conversation.id}
                                        href={conversationShow(conversation.id)}
                                        className="flex min-w-0 flex-col gap-3 p-4 transition-colors hover:bg-muted/50 sm:flex-row sm:items-center sm:justify-between"
                                    >
                                        <div className="flex min-w-0 items-center gap-3">
                                            <div className="flex size-10 shrink-0 items-center justify-center rounded-lg bg-muted">
                                                <MessageSquare className="size-5 text-muted-foreground" />
                                            </div>
                                            <div className="min-w-0">
                                                <p className="truncate font-medium">
                                                    {conversation.title}
                                                </p>
                                                <p className="truncate text-sm text-muted-foreground">
                                                    {conversation.last_message_preview ||
                                                        'No cached messages'}
                                                </p>
                                            </div>
                                        </div>

                                        <div className="flex shrink-0 items-center gap-2 text-sm text-muted-foreground">
                                            {conversation.unread_count > 0 && (
                                                <Badge>
                                                    {conversation.unread_count}
                                                </Badge>
                                            )}
                                            <Send className="size-4" />
                                        </div>
                                    </Link>
                                ))}
                            </div>
                        )}
                    </section>
                </div>
            </div>
        </>
    );
}

EitaaConversations.layout = {
    breadcrumbs: [
        {
            title: 'Eitaa accounts',
            href: accountsIndex(),
        },
        {
            title: 'Messages',
            href: conversationsIndex.url({ eitaaAccount: ':account' }),
        },
    ],
};
