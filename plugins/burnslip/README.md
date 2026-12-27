# BurnSlip

Send a password, API key or private note as a link that opens once. You enter the secret in your own browser, so it never appears in the conversation. Free, with no account.

## Install

```sh
claude plugin marketplace add Kevinchamplin/burnslip
claude plugin install burnslip@burnslip
```

## What you can ask

- "Help me send my accountant a password."
- "Make a strong password for the new hire and let me send it as a one-time link."
- "I need an API key from a client. What's the safe way to get it?"

## What's inside

- **A skill, `share-a-secret`.** Written guidance for sending and collecting secrets safely. It runs no code.
- **The BurnSlip connector, `https://burnslip.com/mcp`.** It has two read-only tools and needs no sign-in. `start_secure_share` returns the page where you enter the secret. `burnslip_guide` explains how BurnSlip works.

## What it sends

The connector takes only the options for the page: how long the link lasts, and whether to make a password and how long. It has no field for a secret and refuses anything else. Your browser encrypts the secret on burnslip.com before it's sent, and the key stays in the part of the link browsers never send to a server.

The plugin has no hooks or scripts, installs nothing else and reads none of your files.

## Know the limits

The first person to open a link gets the secret, a reader can copy what they see, and nothing can be recovered once it's opened or expired.

[How it works](https://burnslip.com/docs) · [Privacy](https://burnslip.com/privacy) · [Help](https://champlinenterprises.com/contact)

The code is under the MIT license. The BurnSlip name and logo belong to Champlin Enterprises, LLC.
