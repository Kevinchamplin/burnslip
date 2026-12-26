<?php
declare(strict_types=1);

/** The "use it for" pages. Slug => copy. Routed by .htaccess to use.php. */
function ot_uses(): array
{
    return [
        'send-password-securely' => [
            'nav'   => 'Sending a password',
            'title' => 'Send a password securely, free | BurnSlip',
            'desc'  => 'Send a password with a link that opens once and then deletes itself. Encrypted in your browser. Free, with no account for you or the person receiving it.',
            'h1'    => 'Send a password without leaving it lying around.',
            'lede'  => 'Paste the password, send the link. It opens once, then the password is deleted.',
            'why_h' => 'The trouble with just texting it',
            'why'   => [
                'A password sent by email or chat stays in both people’s history until somebody deletes it. It also turns up in search, in synced devices and in backups.',
                'If either account is broken into next year, that old message is still there. A BurnSlip link is already dead by then.',
            ],
            'how_h' => 'How to send one well',
            'how'   => [
                'Paste only the password. Say which account it is for in your normal message, so the two never sit together.',
                'Pick a short expiry if they are waiting for it. One hour is plenty.',
                'Ask them to save it in a password manager and change it if it was a temporary one.',
            ],
            'faq'   => [
                'Does the other person need an account?' => 'No. They click the link, press Reveal and copy the password. There is nothing to install.',
                'What if someone else opens the link first?' => 'They would see the password, and your recipient would find the link already used. That is your signal to change it. For anything important, add a passphrase and share it another way.',
            ],
        ],
        'share-api-key' => [
            'nav'   => 'Sharing an API key',
            'title' => 'Share an API key securely with a one-time link | BurnSlip',
            'desc'  => 'Hand over an API key, token or database credential with an encrypted link that opens once. It stays out of Slack history, tickets and commits.',
            'h1'    => 'Hand over an API key, not a permanent record of it.',
            'lede'  => 'Keys end up in chat logs, tickets and commits. Send a link that works one time instead.',
            'why_h' => 'Why keys leak from messages',
            'why'   => [
                'Team chat is searchable by everyone in the channel, including people who join later. Tickets get exported. Both are easy places for a live key to be forgotten.',
                'With BurnSlip, the message left behind holds a used link. The key itself was encrypted in your browser and deleted from our server when it was read.',
            ],
            'how_h' => 'A safer handover',
            'how'   => [
                'Create a key with only the access that person needs, rather than sharing yours.',
                'Paste the key, or a whole block of environment variables. Line breaks are kept, up to 100,000 characters.',
                'Add a passphrase for production keys, and give it to them on a call.',
            ],
            'faq'   => [
                'Can I send several values at once?' => 'Yes. Paste them all in. The recipient gets the exact text, line breaks included.',
                'Will a link preview in Slack or Teams use up the link?' => 'Previews load the page but do not press Reveal, so they do not use it up. The secret is only deleted when somebody presses the button.',
            ],
        ],
        'self-destructing-note' => [
            'nav'   => 'Writing a private note',
            'title' => 'Self-destructing note: write it, send it, gone | BurnSlip',
            'desc'  => 'Write a private note that deletes itself after it is read once. Encrypted in your browser. Free, no sign-up, no ads.',
            'h1'    => 'Write a note that is gone once it is read.',
            'lede'  => 'For the things you would rather say once: a door code, a surprise, a private detail.',
            'why_h' => 'Some messages do not need to last',
            'why'   => [
                'Most of what we send is kept by default. A gate code or an account number is useful for a minute and a nuisance for years.',
                'A BurnSlip note is stored scrambled, can be opened one time, and disappears by itself if nobody opens it.',
            ],
            'how_h' => 'Good to know before you send',
            'how'   => [
                'Tell them it opens once, so they read it when they have a moment.',
                'Choose how long it waits for them, from 5 minutes to 7 days.',
                'Remember that a reader can still copy or photograph what they see. BurnSlip clears the trail, not their memory.',
            ],
            'faq'   => [
                'Can I get a note back after it is read?' => 'No. It is deleted as it is opened, and we never had a readable copy.',
                'Can I tell whether it was read?' => 'If you open the link yourself after they have, it says the secret is gone. Do not press Reveal before then, or you will use it up.',
            ],
        ],
    ];
}
