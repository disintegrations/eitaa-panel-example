import { Form, Head, Link, usePoll } from '@inertiajs/react';
import { ArrowLeft, RefreshCw, Send } from 'lucide-react';
import EitaaConversationController from '@/actions/App/Http/Controllers/Eitaa/EitaaConversationController';
import EitaaMessageController from '@/actions/App/Http/Controllers/Eitaa/EitaaMessageController';
import InputError from '@/components/input-error';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { index as conversationsIndex } from '@/routes/eitaa/accounts/conversations';
import { show as conversationShow } from '@/routes/eitaa/conversations';
import type { EitaaConversation, EitaaMessage } from '@/types';

type Props = {
    account: {
        id: number;
        display_name: string;
        phone: string;
    };
    conversation: EitaaConversation;
    messages: EitaaMessage[];
    pollSeconds: number;
};

export default function EitaaConversationShow({
    account,
    conversation,
    messages,
    pollSeconds,
}: Props) {
    usePoll(
        Math.max(pollSeconds, 5) * 1000,
        {
            only: ['conversation', 'messages'],
        },
        {
            mode: 'rest',
        },
    );

    return (
        <>
            <Head title={conversation.title} />

            <div className="flex h-full min-h-0 flex-1 flex-col p-4">
                <div className="mb-4 flex flex-col gap-3 border-b pb-4 sm:flex-row sm:items-center sm:justify-between">
                    <div className="min-w-0">
                        <Button variant="ghost" size="sm" asChild>
                            <Link href={conversationsIndex(account.id)}>
                                <ArrowLeft className="size-4" />
                                Conversations
                            </Link>
                        </Button>
                        <h1 className="mt-2 truncate text-2xl font-semibold tracking-normal">
                            {conversation.title}
                        </h1>
                        <p className="text-sm text-muted-foreground">
                            {account.display_name}
                            {conversation.synced_at
                                ? ` · synced ${new Date(conversation.synced_at).toLocaleTimeString()}`
                                : ''}
                        </p>
                    </div>

                    <Form
                        {...EitaaConversationController.sync.form(
                            conversation.id,
                        )}
                    >
                        {({ processing }) => (
                            <Button variant="outline" disabled={processing}>
                                <RefreshCw className="size-4" />
                                Refresh
                            </Button>
                        )}
                    </Form>
                </div>

                <section className="min-h-[55vh] flex-1 overflow-y-auto rounded-lg border bg-card p-4">
                    {messages.length === 0 ? (
                        <div className="flex h-full min-h-80 items-center justify-center text-sm text-muted-foreground">
                            No cached messages in this conversation.
                        </div>
                    ) : (
                        <div className="flex flex-col gap-3">
                            {messages.map((message) => (
                                <div
                                    key={message.id}
                                    className={
                                        message.outgoing
                                            ? 'flex justify-end'
                                            : 'flex justify-start'
                                    }
                                >
                                    <div
                                        className={
                                            message.outgoing
                                                ? 'max-w-[min(78%,42rem)] rounded-lg bg-primary px-3 py-2 text-primary-foreground'
                                                : 'max-w-[min(78%,42rem)] rounded-lg bg-muted px-3 py-2'
                                        }
                                    >
                                        <p className="text-sm break-words whitespace-pre-wrap">
                                            {message.body || ''}
                                        </p>
                                        <div className="mt-1 flex items-center justify-end gap-2 text-[11px] opacity-75">
                                            {message.status !== 'sent' && (
                                                <Badge
                                                    variant={
                                                        message.status ===
                                                        'failed'
                                                            ? 'destructive'
                                                            : 'secondary'
                                                    }
                                                >
                                                    {message.status}
                                                </Badge>
                                            )}
                                            {message.sent_at && (
                                                <span>
                                                    {new Date(
                                                        message.sent_at,
                                                    ).toLocaleTimeString()}
                                                </span>
                                            )}
                                        </div>
                                        {message.failure_reason && (
                                            <p className="mt-1 text-xs opacity-80">
                                                {message.failure_reason}
                                            </p>
                                        )}
                                    </div>
                                </div>
                            ))}
                        </div>
                    )}
                </section>

                <Form
                    {...EitaaMessageController.store.form(conversation.id)}
                    resetOnSuccess={['message']}
                    options={{
                        preserveScroll: true,
                    }}
                    className="mt-4"
                >
                    {({ processing, errors }) => (
                        <div className="grid gap-2">
                            <div className="flex gap-2">
                                <Input
                                    name="message"
                                    placeholder="Message"
                                    autoComplete="off"
                                />
                                <Button
                                    type="submit"
                                    disabled={processing}
                                    size="icon"
                                    aria-label="Send message"
                                >
                                    <Send className="size-4" />
                                </Button>
                            </div>
                            <InputError message={errors.message} />
                        </div>
                    )}
                </Form>
            </div>
        </>
    );
}

EitaaConversationShow.layout = {
    breadcrumbs: [
        {
            title: 'Conversation',
            href: conversationShow.url({ eitaaConversation: ':conversation' }),
        },
    ],
};
