export type EitaaAccount = {
    id: number;
    phone: string;
    username: string | null;
    first_name: string | null;
    last_name: string | null;
    display_name: string;
    status: string;
    contacts_count: number;
    conversations_count: number;
    contacts_synced_at: string | null;
    dialogs_synced_at: string | null;
    created_at: string;
};

export type EitaaLoginAttempt = {
    id: number;
    phone: string;
    status: 'code_sent' | 'signup_required';
    expires_at: string;
};

export type EitaaContact = {
    id: number;
    eitaa_user_id: string;
    phone: string | null;
    username: string | null;
    first_name: string | null;
    last_name: string | null;
    display_name: string;
    is_contact: boolean;
    is_mutual_contact: boolean;
};

export type EitaaConversation = {
    id: number;
    peer_id: string;
    title: string;
    username: string | null;
    unread_count: number;
    last_message_preview: string | null;
    last_message_at: string | null;
    synced_at: string | null;
};

export type EitaaMessage = {
    id: number;
    eitaa_message_id: number | null;
    outgoing: boolean;
    body: string | null;
    status: 'pending' | 'sent' | 'failed';
    failure_reason: string | null;
    sent_at: string | null;
};
