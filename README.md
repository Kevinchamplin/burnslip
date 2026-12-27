# BurnSlip

**One link. One look. Gone.**

Send a password, a key or a private note as a link that opens once. Free, with no account, at [burnslip.com](https://burnslip.com).

Your browser encrypts the secret with AES-256-GCM before anything is sent. The key stays in the part of the link after `#`, which browsers never send to a server. We store text we can't read, and delete it the moment it's opened.

This repository holds the site and the local tool, so you can check that for yourself.

## Use it with an AI assistant

| | What it does | What the assistant sees |
|---|---|---|
| **Connector** `https://burnslip.com/mcp` | Hands you a BurnSlip page to enter the secret on | Never the secret or the link |
| **Local tool** (below) | Encrypts on your computer and returns the link | The link, which it could open. The tool doesn't show it the secret |

Setup steps for Claude, ChatGPT, Grok, Gemini and coding tools: [burnslip.com/ai](https://burnslip.com/ai).

### Claude Code plugin

The connector plus a short skill for sending and collecting secrets safely:

```sh
claude plugin marketplace add Kevinchamplin/burnslip
claude plugin install burnslip@burnslip
```

## Local tool

It needs Node 20 or newer and has no dependencies.

```sh
# type or paste a secret, get a link
npx -y github:Kevinchamplin/burnslip#v1.0.1

# from another program
pbpaste | npx -y github:Kevinchamplin/burnslip#v1.0.1 --expires 1h

# open a link you were sent: paste it when asked (this uses it up)
npx -y github:Kevinchamplin/burnslip#v1.0.1 open
```

As an MCP server for an assistant that runs on your machine:

```sh
claude mcp add --scope user burnslip-local -- npx -y github:Kevinchamplin/burnslip#v1.0.1 mcp
codex mcp add burnslip-local -- npx -y github:Kevinchamplin/burnslip#v1.0.1 mcp
```

- `create_secret_link` makes a password on your machine and returns only the link. It can also send text, or a file from a folder you allow with `--allow-files <folder>`, but never a hidden one such as `.env`.
- `open_secret_link` saves what you were sent to `~/.burnslip/received`, readable only by you, and tells the assistant where it is, not what it says.

## Know the limits

- The first person to open a link gets the secret. Send it somewhere only they can read.
- A reader can copy what they see.
- You trust the code the site serves you. The local tool, run at a release you've checked, avoids that on your side. Release tags here can't be moved, and you can use a full commit ID instead of a tag if you'd rather. A recipient who opens the link in a browser still uses our page.
- An assistant on your computer runs with your access. The local tool doesn't show it a secret, but it holds the link and could read a saved file. If you don't want to rely on that, use the connector.
- Nothing can be recovered once it's opened or expired.

More at [burnslip.com/docs](https://burnslip.com/docs).

## What's here

- `cli/` the local tool
- `plugins/burnslip/` the Claude Code plugin, and `server.json` the MCP Registry listing
- `public/` the site, its API (`api.php`), the connector (`mcp.php`) and the browser encryption (`assets/crypto.js`)
- `error-reporter.php` is an optional file for a site's own error tracking. Ours isn't here because it holds our settings; `public/lib/bootstrap.php` shows what is removed before it runs
- `schema.sql`, `config.sample.php`, `cron/` what the site needs to run
- `tests/` run `node tests/ai.mjs <address of a running copy>`, and `python3 tests/terminal.py <address>`

Found a security problem? See [SECURITY.md](SECURITY.md).

## License

The code is under the [MIT license](LICENSE). The BurnSlip name, logo and artwork (`public/assets/brand/`, and the share images in `public/assets/`) aren't: they belong to Champlin Enterprises, LLC, so please use your own if you run a copy. The Bricolage Grotesque font is under the [SIL Open Font License](OFL.txt).
