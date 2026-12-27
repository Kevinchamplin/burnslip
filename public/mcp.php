<?php
declare(strict_types=1);

/**
 * BurnSlip for AI assistants: a public MCP server (Streamable HTTP, stateless, no sign-in).
 *
 * It never handles a secret. Its tools hand back a BurnSlip page for the person to
 * use in their own browser, so nothing private passes through the assistant or
 * through us. No tool accepts free text, and arguments are never logged.
 *
 * Speaks MCP 2026-07-28 and, for assistants that have not moved yet, 2025-03-26 to 2025-11-25.
 * No per-network limit: every user of one assistant arrives from the same few
 * addresses, and nothing here touches the database.
 */

require __DIR__ . '/lib/bootstrap.php';

const MCP_CURRENT  = '2026-07-28';
const MCP_LEGACY   = ['2025-11-25', '2025-06-18', '2025-03-26'];
const MCP_ORIGINS  = ['https://burnslip.com', 'https://claude.ai', 'https://claude.com', 'https://chatgpt.com', 'https://grok.com', 'https://gemini.google.com'];
const MCP_EXPIRY   = ['5m' => '5 minutes', '1h' => '1 hour', '1d' => '1 day', '3d' => '3 days', '7d' => '7 days'];
const MCP_MAX_BODY = 65536;

const MCP_INSTRUCTIONS = 'BurnSlip (https://burnslip.com) is a free way to send a password, API key or private note as a link '
    . 'that opens once and then deletes itself. Use it when the person wants to send or collect a secret, or asks for a safe way to do that. '
    . 'Never ask the person to type the secret into this conversation, and never pass one to a tool. '
    . 'Call start_secure_share and give them the page it returns: they enter the secret there, in their own browser, and send the resulting link themselves. '
    . 'If they paste one anyway, do not repeat it or save it anywhere, and suggest changing it if others can read this conversation. '
    . 'Never open or fetch a BurnSlip link that contains /s/, because opening it uses it up.';

ot_security_headers();

$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
if ($method !== 'POST') {
    if ($method === 'GET' && str_contains((string) ($_SERVER['HTTP_ACCEPT'] ?? ''), 'text/html')) {
        header('Location: /ai', true, 302); // someone pasted the address into a browser
        exit;
    }
    header('Allow: POST');
    ot_json(['error' => 'method_not_allowed'], 405);
}

$origin = (string) ($_SERVER['HTTP_ORIGIN'] ?? '');
if ($origin !== '' && !in_array($origin, MCP_ORIGINS, true)) {
    mcp_send(mcp_error(null, -32600, 'Origin not allowed'), 403);
}
if (stripos((string) ($_SERVER['CONTENT_TYPE'] ?? ''), 'application/json') !== 0) {
    mcp_send(mcp_error(null, -32600, 'Send application/json'), 415);
}
$raw = (string) file_get_contents('php://input', false, null, 0, MCP_MAX_BODY + 1);
if (strlen($raw) > MCP_MAX_BODY) {
    mcp_send(mcp_error(null, -32600, 'Request too large'), 413);
}
$msg = json_decode($raw, true, 32);
if (!is_array($msg) || $msg === []) {
    mcp_send(mcp_error(null, -32700, 'Parse error'), 400);
}

// Only 2025-03-26 sends several messages at once.
if (array_is_list($msg)) {
    $out = [];
    foreach (array_slice($msg, 0, 20) as $one) {
        [$reply] = is_array($one) ? mcp_handle($one) : [mcp_error(null, -32600, 'Invalid request')];
        if ($reply !== null) {
            $out[] = $reply;
        }
    }
    mcp_send($out ?: null, $out ? 200 : 202);
}
mcp_send(...mcp_handle($msg));

/** @return array{0: ?array, 1: int} the reply (null for none) and its HTTP status */
function mcp_handle(array $m): array
{
    $rpc = $m['method'] ?? null;
    $id  = $m['id'] ?? null;
    if (($m['jsonrpc'] ?? '') !== '2.0' || !is_string($rpc) || !(is_int($id) || is_string($id) || $id === null)) {
        return [mcp_error(null, -32600, 'Invalid request'), 400];
    }
    if (!array_key_exists('id', $m)) {
        return [null, 202]; // a notification: nothing to answer
    }
    $params = is_array($m['params'] ?? null) ? $m['params'] : [];
    $meta   = is_array($params['_meta'] ?? null) ? $params['_meta'] : [];

    $header = $_SERVER['HTTP_MCP_PROTOCOL_VERSION'] ?? null;
    $asked  = $meta['io.modelcontextprotocol/protocolVersion'] ?? null;
    $modern = $asked !== null || $rpc === 'server/discover' || $header === MCP_CURRENT;

    if ($modern) {
        if ($asked === null || !is_string($asked) || $asked !== $header) {
            return [mcp_error($id, -32020, 'MCP-Protocol-Version does not match the request'), 400];
        }
        if ($asked !== MCP_CURRENT) {
            return [mcp_error($id, -32022, 'Unsupported protocol version', ['supported' => [MCP_CURRENT], 'requested' => preg_match('#^[\w.-]{1,32}$#D', $asked) ? $asked : '']), 400];
        }
        if (($_SERVER['HTTP_MCP_METHOD'] ?? null) !== $rpc) {
            return [mcp_error($id, -32020, 'Mcp-Method does not match the request'), 400];
        }
        if ($rpc === 'tools/call' && ($_SERVER['HTTP_MCP_NAME'] ?? null) !== ($params['name'] ?? '')) {
            return [mcp_error($id, -32020, 'Mcp-Name does not match the request'), 400];
        }
    } elseif ($header !== null && $rpc !== 'initialize' && !in_array($header, MCP_LEGACY, true)) {
        return [mcp_error($id, -32600, 'Unsupported protocol version'), 400];
    }

    switch ($rpc) {
        case 'server/discover':
            return mcp_ok($id, [
                'supportedVersions' => [MCP_CURRENT],
                'capabilities'      => ['tools' => new stdClass()],
                'instructions'      => MCP_INSTRUCTIONS,
            ], true, true);
        case 'initialize':
            $want = $params['protocolVersion'] ?? '';
            return mcp_ok($id, [
                'protocolVersion' => in_array($want, MCP_LEGACY, true) ? $want : MCP_LEGACY[0],
                'capabilities'    => ['tools' => new stdClass()],
                'serverInfo'      => mcp_server_info(),
                'instructions'    => MCP_INSTRUCTIONS,
            ], false);
        case 'ping':
            return mcp_ok($id, [], $modern);
        case 'tools/list':
            return mcp_ok($id, ['tools' => mcp_tools()], $modern, true);
        case 'tools/call':
            $args = $params['arguments'] ?? [];
            if (!is_array($args)) {
                return [mcp_error($id, -32602, 'Invalid arguments'), $modern ? 400 : 200];
            }
            $result = match ($params['name'] ?? '') {
                'start_secure_share' => mcp_start_secure_share($args),
                'burnslip_guide'     => mcp_guide($args),
                default              => null,
            };
            return $result === null
                ? [mcp_error($id, -32602, 'Unknown tool'), $modern ? 400 : 200]
                : mcp_ok($id, $result, $modern);
        default:
            return [mcp_error($id, -32601, 'Method not found'), $modern ? 404 : 200];
    }
}

function mcp_tools(): array
{
    $safe = ['readOnlyHint' => true, 'destructiveHint' => false, 'idempotentHint' => true, 'openWorldHint' => false];
    return [
        [
            'name'        => 'start_secure_share',
            'title'       => 'Start a secure share',
            'description' => 'Returns the address of a BurnSlip page where the person can turn a password, API key or private note into a link that opens once '
                . 'and then deletes itself. Use it when someone wants to send a secret to another person. '
                . 'The page can also generate a strong password. This tool does not accept the secret or create the link: '
                . 'the person does both on the page, in their own browser.',
            'inputSchema' => [
                'type'                 => 'object',
                'properties'           => [
                    'expires_in'        => ['type' => 'string', 'enum' => array_keys(MCP_EXPIRY), 'default' => '1d', 'description' => 'How long an unopened link lasts.'],
                    'generate_password' => ['type' => 'boolean', 'default' => false, 'description' => 'Have the person\'s browser create a new strong password, so nobody has to invent one.'],
                    'password_length'   => ['type' => 'integer', 'minimum' => 12, 'maximum' => 64, 'default' => 20, 'description' => 'Length of the generated password.'],
                ],
                'additionalProperties' => false,
            ],
            'outputSchema' => [
                'type'       => 'object',
                'properties' => ['page' => ['type' => 'string'], 'expires_in' => ['type' => 'string']],
                'required'   => ['page', 'expires_in'],
            ],
            'annotations' => ['title' => 'Start a secure share'] + $safe,
        ],
        [
            'name'        => 'burnslip_guide',
            'title'       => 'BurnSlip guide',
            'description' => 'How BurnSlip works, what it can and cannot protect, and how to ask someone else to send a secret safely. '
                . 'Use it to answer questions about BurnSlip.',
            'inputSchema' => ['type' => 'object', 'additionalProperties' => false],
            'annotations' => ['title' => 'BurnSlip guide'] + $safe,
        ],
    ];
}

function mcp_start_secure_share(array $a): array
{
    // Say which options exist, but never repeat what was sent: it might be the secret.
    if (array_diff_key($a, ['expires_in' => 1, 'generate_password' => 1, 'password_length' => 1])) {
        return mcp_text('This tool only takes expires_in, generate_password and password_length. '
            . 'If you sent the secret, it was not stored or passed on. Give the person https://burnslip.com and let them enter it there.', true);
    }
    $expires  = $a['expires_in'] ?? '1d';
    $generate = $a['generate_password'] ?? false;
    $length   = $a['password_length'] ?? 20;
    if (!is_string($expires) || !isset(MCP_EXPIRY[$expires])) {
        return mcp_text('expires_in must be one of: ' . implode(', ', array_keys(MCP_EXPIRY)) . '.', true);
    }
    if (!is_bool($generate) || !is_int($length) || $length < 12 || $length > 64) {
        return mcp_text('generate_password must be true or false, and password_length a whole number from 12 to 64.', true);
    }

    // Options ride after the #, which browsers never send to a server.
    $page = OT_BASE_URL . '/#expires=' . $expires . ($generate ? '&generate=' . $length : '');
    $text = "Give the person this page:\n$page\n\n"
        . ($generate
            ? 'It creates a ' . $length . '-character password in their browser. They should save their own copy first, then press "Get my link".'
            : 'They enter the secret there and press "Get my link".')
        . ' They then send the link themselves. It opens once and expires after ' . MCP_EXPIRY[$expires] . ' if nobody opens it. '
        . 'They should not paste the secret or the finished link here.';
    return mcp_text($text) + ['structuredContent' => ['page' => $page, 'expires_in' => MCP_EXPIRY[$expires]]];
}

function mcp_guide(array $a): array
{
    if ($a) {
        return mcp_text('This tool takes no options. If you sent a secret, it was not stored or passed on.', true);
    }
    return mcp_text(<<<'T'
BurnSlip sends a password, API key or private note as a link that opens once. Free, no account, no ads. https://burnslip.com

How it works
- The sender's browser encrypts the secret (AES-256-GCM) before anything is sent. The key is in the link after the # sign, which browsers never send to a server, so BurnSlip cannot read secrets.
- The first person to press Reveal sees it, and it is deleted from the server in the same step. Unopened links delete themselves after 5 minutes to 7 days.
- An optional passphrase adds a second lock. Share it a different way, such as a phone call.
- Text only, up to 100,000 characters. It does not send files.

To ask someone else for a secret
- Send them https://burnslip.com and ask them to make a link and send it back.

Honest limits
- Whoever opens the link first gets the secret. If the intended reader finds it gone, change the password.
- A reader can still copy or photograph what they see.
- Nothing can be recovered once it is opened or expired.

Using it with an AI assistant
- The secret is entered on the BurnSlip page, so it never has to be typed into the conversation.
- Opening a link that contains /s/ uses it up, even when software opens it.
- Assistants that run on the person's own computer can create links there with the local tool. See https://burnslip.com/ai
- For passwords someone needs every day, a password manager is the right place. BurnSlip is for handing one over.
T);
}

function mcp_server_info(): array
{
    return [
        'name'        => 'burnslip',
        'title'       => 'BurnSlip',
        'version'     => OT_VERSION,
        'description' => 'Send a password or private note as a link that opens once.',
        'websiteUrl'  => OT_BASE_URL,
        'icons'       => [['src' => OT_BASE_URL . '/assets/brand/icon-512.png', 'mimeType' => 'image/png', 'sizes' => ['512x512']]],
    ];
}

function mcp_text(string $text, bool $error = false): array
{
    return ['content' => [['type' => 'text', 'text' => $text]], 'isError' => $error];
}

/** @return array{0: array, 1: int} */
function mcp_ok(int|string|null $id, array $result, bool $modern, bool $cacheable = false): array
{
    if ($modern) {
        $result += ['resultType' => 'complete', '_meta' => ['io.modelcontextprotocol/serverInfo' => mcp_server_info()]];
        if ($cacheable) {
            $result += ['ttlMs' => 3600000, 'cacheScope' => 'public'];
        }
    }
    return [['jsonrpc' => '2.0', 'id' => $id, 'result' => $result ?: new stdClass()], 200];
}

function mcp_error(int|string|null $id, int $code, string $message, array $data = []): array
{
    return ['jsonrpc' => '2.0', 'id' => $id, 'error' => ['code' => $code, 'message' => $message] + ($data ? ['data' => $data] : [])];
}

function mcp_send(?array $reply, int $status): never
{
    if ($reply === null) {
        http_response_code($status);
        exit;
    }
    ot_json($reply, $status);
    exit;
}
