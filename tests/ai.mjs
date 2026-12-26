// Tests for the hosted connector and the local tool, against a running site.
//   node tests/ai.mjs http://127.0.0.1:8977
import assert from 'node:assert/strict';
import { spawn, spawnSync } from 'node:child_process';
import { linkSync, mkdirSync, mkdtempSync, readdirSync, readFileSync, statSync, symlinkSync, writeFileSync } from 'node:fs';
import { createServer } from 'node:http';
import { tmpdir } from 'node:os';
import path from 'node:path';
import { fileURLToPath } from 'node:url';

const BASE = (process.argv[2] || 'http://127.0.0.1:8977').replace(/\/$/, '');
const CLI = fileURLToPath(new URL('../cli/burnslip.mjs', import.meta.url));
const NOW = '2026-07-28';
const home = mkdtempSync(path.join(tmpdir(), 'burnslip-test-'));
const env = { PATH: process.env.PATH, HOME: home, BURNSLIP_URL: BASE };
let n = 0;
const t = async (name, fn) => { await fn(); n++; console.log('ok', name); };

/* ---------- hosted ---------- */

const post = (body, headers = {}) => fetch(BASE + '/mcp', {
  method: 'POST', redirect: 'manual',
  headers: { 'Content-Type': 'application/json', Accept: 'application/json, text/event-stream', ...headers },
  body: typeof body === 'string' ? body : JSON.stringify(body),
});
const modern = (method, params = {}, headers = {}) => post(
  { jsonrpc: '2.0', id: 1, method, params: { ...params, _meta: { 'io.modelcontextprotocol/protocolVersion': NOW, 'io.modelcontextprotocol/clientCapabilities': {} } } },
  { 'MCP-Protocol-Version': NOW, 'Mcp-Method': method, ...(params.name ? { 'Mcp-Name': params.name } : {}), ...headers });
const share = async (args) => (await (await modern('tools/call', { name: 'start_secure_share', arguments: args })).json()).result;

await t('hosted: discover', async () => {
  const { result } = await (await modern('server/discover')).json();
  assert.deepEqual(result.supportedVersions, [NOW]);
  assert.equal(result.resultType, 'complete');
  assert.equal(result.cacheScope, 'public');
  assert.ok(result.ttlMs > 0);
});
await t('hosted: tools are read-only and take no free text', async () => {
  const { result } = await (await modern('tools/list')).json();
  assert.equal(result.tools.length, 2);
  for (const tool of result.tools) {
    assert.ok(tool.title && tool.annotations.readOnlyHint && tool.annotations.destructiveHint === false);
    assert.equal(tool.inputSchema.additionalProperties, false);
    for (const p of Object.values(tool.inputSchema.properties ?? {})) assert.ok(p.type !== 'string' || p.enum);
  }
});
await t('hosted: version and header rules', async () => {
  assert.equal((await modern('tools/list', {}, { 'Mcp-Method': 'ping' })).status, 400);
  assert.equal((await modern('nope')).status, 404);
  const old = await post({ jsonrpc: '2.0', id: 1, method: 'tools/list', params: { _meta: { 'io.modelcontextprotocol/protocolVersion': '2030-01-01' } } }, { 'MCP-Protocol-Version': '2030-01-01' });
  assert.equal(old.status, 400);
  assert.equal((await old.json()).error.code, -32022);
});
await t('hosted: older assistants', async () => {
  for (const v of ['2025-11-25', '2025-06-18', '2025-03-26']) {
    const r = await (await post({ jsonrpc: '2.0', id: 0, method: 'initialize', params: { protocolVersion: v, capabilities: {}, clientInfo: { name: 't', version: '1' } } })).json();
    assert.equal(r.id, 0);
    assert.equal(r.result.protocolVersion, v);
    assert.equal(r.result.resultType, undefined);
  }
  const note = await post({ jsonrpc: '2.0', method: 'notifications/initialized' });
  assert.equal(note.status, 202);
  assert.equal(await note.text(), '');
  assert.equal((await (await post([{ jsonrpc: '2.0', id: 1, method: 'ping' }, { jsonrpc: '2.0', id: 2, method: 'tools/list' }])).json()).length, 2);
});
await t('hosted: share page', async () => {
  const r = await share({ expires_in: '1h', generate_password: true, password_length: 24 });
  assert.match(r.structuredContent.page, /^https:\/\/burnslip\.com\/#expires=1h&generate=24$/);
});
await t('hosted: a secret sent by mistake is refused and not repeated', async () => {
  for (const args of [{ secret: 'hunter2-XYZ' }, { expires_in: 'hunter2-XYZ' }, { password_length: 'hunter2-XYZ' }, { expires_in: ['hunter2-XYZ'] }]) {
    const r = await share(args);
    assert.equal(r.isError, true);
    assert.ok(!JSON.stringify(r).includes('hunter2'));
  }
});
await t('hosted: hostile input', async () => {
  assert.equal((await post('{')).status, 400);
  assert.equal((await post('"x"')).status, 400);
  assert.equal((await post('[]')).status, 400);
  assert.equal((await post('x'.repeat(70000))).status, 413);
  assert.equal((await post({ jsonrpc: '2.0', id: {}, method: 'ping' })).status, 400);
  assert.equal((await post({ jsonrpc: '2.0', id: 1, method: ['ping'] })).status, 400);
  assert.equal((await post({ jsonrpc: '2.0', id: 1, method: 'ping' }, { Origin: 'https://evil.example' })).status, 403);
  assert.equal((await post({ jsonrpc: '2.0', id: 1, method: 'ping' }, { 'Content-Type': 'text/plain' })).status, 415);
  for (const params of [{ name: ['x'] }, { name: {}, arguments: 5 }, { name: 'start_secure_share', arguments: 'x' }, 7, null, { _meta: 3 }]) {
    const r = await post({ jsonrpc: '2.0', id: 1, method: 'tools/call', params });
    assert.ok(r.status < 500, JSON.stringify(params));
    assert.ok((await r.json()).error);
  }
  assert.equal((await fetch(BASE + '/mcp', { headers: { Accept: 'text/event-stream' } })).status, 405);
  assert.equal((await fetch(BASE + '/mcp', { headers: { Accept: 'text/html' }, redirect: 'manual' })).status, 302);
});

await t('hosted: the guide refuses anything sent to it, and nothing long is repeated', async () => {
  const r = (await (await modern('tools/call', { name: 'burnslip_guide', arguments: { secret: 'hunter2-XYZ' } })).json()).result;
  assert.equal(r.isError, true);
  assert.ok(!JSON.stringify(r).includes('hunter2'));
  assert.equal((await (await modern('tools/call', { name: 'burnslip_guide', arguments: {} })).json()).result.isError, false);
  const v = 'hunter2 '.repeat(500);
  const old = await (await post({ jsonrpc: '2.0', id: 1, method: 'ping', params: { _meta: { 'io.modelcontextprotocol/protocolVersion': v.trim() } } }, { 'MCP-Protocol-Version': v.trim() })).text();
  assert.ok(!old.includes('hunter2'));
});

/* ---------- local ---------- */

const run = (args, input = '') => spawnSync(process.execPath, [CLI, ...args], { env, input, encoding: 'utf8' });
const received = path.join(home, '.burnslip', 'received');
const saved = () => { try { return readdirSync(received).length; } catch { return 0; } };

/** A stand-in for the site that can misbehave. Records what it was asked. */
async function fakeSite(answer) {
  const asked = [];
  const server = createServer((req, res) => {
    const action = new URL(req.url, 'http://x').searchParams.get('action');
    asked.push(action);
    req.resume().on('end', () => answer(action, res));
  });
  await new Promise((r) => server.listen(0, '127.0.0.1', r));
  const base = `http://127.0.0.1:${server.address().port}`;
  const go = (args, input = '') => new Promise((resolve) => {
    const p = spawn(process.execPath, [CLI, ...args], { env: { ...env, BURNSLIP_URL: base } });
    let stdout = ''; let stderr = '';
    p.stdout.on('data', (d) => { stdout += d; }); p.stderr.on('data', (d) => { stderr += d; });
    p.on('close', (status) => resolve({ status, stdout, stderr }));
    p.stdin.end(input);
  });
  return { base, asked, go, end: () => { server.closeAllConnections(); server.close(); } };
}
const json = (res, body, status = 200) => { res.writeHead(status, { 'Content-Type': 'application/json' }); res.end(JSON.stringify(body)); };
const LINK = new RegExp(`^${BASE.replaceAll('.', '\\.')}/s/[\\w-]{22}#2k[\\w-]{43}$`);

await t('terminal: round trip, once only', async () => {
  const text = 'p\u00e4ss \ud83d\udd25 <b>&"\'\nline two\n';
  const made = run([], text);
  assert.equal(made.status, 0, made.stderr);
  assert.match(made.stdout.trim(), LINK);
  assert.equal(run(['open', made.stdout.trim()]).stdout, text);
  const again = run(['open', made.stdout.trim()]);
  assert.equal(again.status, 1);
  assert.match(again.stderr, /already opened/);
});
await t('terminal: echo adds no line break', async () => {
  assert.equal(run(['open', run([], 'word\n').stdout.trim()]).stdout, 'word');
});
await t('terminal: a cut-off or foreign link is not opened', async () => {
  const link = run([], 'keep me').stdout.trim();
  for (const bad of [link.slice(0, -3), link.split('#')[0], link.replace('#2k', '#k')]) assert.equal(run(['open', bad]).status, 1);
  assert.equal(run(['open', 'https://evil.example/s/' + 'A'.repeat(22) + '#2k' + 'A'.repeat(43)]).status, 1);
  assert.equal(run(['open', link]).stdout, 'keep me');
});
await t('terminal: refuses a secret as an argument, and empty or huge input', async () => {
  const typed = run(['hunter2']);
  assert.match(typed.stderr, /shell history/);
  assert.ok(!typed.stderr.includes('hunter2'));
  assert.equal(run([], '').status, 1);
  assert.equal(run([], 'x'.repeat(100001)).status, 1);
  assert.equal(run(['--expires', 'constructor'], 'x').status, 1);
});

await t('terminal: a wrong-length link is refused before anything is sent', async () => {
  const site = await fakeSite((a, res) => json(res, { exists: true }));
  const id = 'A'.repeat(22);
  for (const frag of ['2k' + 'A'.repeat(42), '2k' + 'A'.repeat(44), '2p' + 'A'.repeat(21), '2p' + 'A'.repeat(43), 'k' + 'A'.repeat(43), '']) {
    assert.equal((await site.go(['open', `${site.base}/s/${id}#${frag}`])).status, 1, frag);
  }
  assert.deepEqual(site.asked, []);
  site.end();
});
await t('terminal: a reply that fails after the burn says so', async () => {
  for (const broken of [(res) => json(res, {}), (res) => res.destroy(), (res) => { res.writeHead(200); res.end('{"iv":"'); }, (res) => json(res, {}, 502), (res) => res.end('x'.repeat(3e6))]) {
    const site = await fakeSite((a, res) => (a === 'status' ? json(res, { exists: true }) : broken(res)));
    const r = await site.go(['open'], `${site.base}/s/${'A'.repeat(22)}#2k${'A'.repeat(43)}`);
    assert.equal(r.status, 1);
    assert.match(r.stderr, /may be used up/);
    site.end();
  }
  const odd = await fakeSite((a, res) => json(res, { id: '../../evil', expires_at: 'x' }));
  const r = await odd.go([], 'secret');
  assert.equal(r.status, 1);
  assert.equal(r.stdout, '');
  odd.end();
});
await t('terminal: messages carry no control characters and repeat nothing', async () => {
  const site = await fakeSite((a, res) => json(res, { message: 'no\x1b]0;owned\x07\x9b2J' }, 400));
  const r = await site.go([], 'secret');
  assert.ok(!/[\x00-\x09\x0b-\x1f\x7f-\x9f]/.test(r.stderr), JSON.stringify(r.stderr));
  site.end();
  assert.ok(!run(['--hunter2']).stderr.includes('hunter2'));
  const bad = spawnSync(process.execPath, [CLI, '--version'], { env: { ...env, BURNSLIP_URL: 'nonsense' }, encoding: 'utf8' });
  assert.match(bad.stderr, /^burnslip: BURNSLIP_URL/);
});
await t('terminal: open reads a piped link, and --save keeps the exact text', async () => {
  const text = 'a\x1b[31mb\r\nc\n';
  assert.equal(run(['open'], run([], text).stdout).stdout, text);
  const file = run(['open', '--save'], run([], text).stdout).stdout.trim();
  assert.equal(readFileSync(file, 'utf8'), text);
  assert.equal(statSync(file).mode & 0o777, 0o600);
  assert.equal(run([], Buffer.from([0xff, 0xfe, 0x41])).status, 1);
});
await t('terminal: a file that cannot be saved leaves the link unopened', async () => {
  const link = run([], 'still here').stdout.trim();
  const before = saved();
  writeFileSync(path.join(home, 'blocked'), '');
  const stuck = { ...env, HOME: path.join(home, 'blocked') };
  const r = spawnSync(process.execPath, [CLI, 'open', '--save', link], { env: stuck, encoding: 'utf8' });
  assert.equal(r.status, 1);
  assert.match(r.stderr, /has not been opened/);
  assert.equal(run(['open', link]).stdout, 'still here');
  assert.equal(run(['open', '--save', link]).status, 1);
  assert.equal(saved(), before, 'a failed open leaves no empty file');
});

function mcp(args = []) {
  const p = spawn(process.execPath, [CLI, 'mcp', ...args], { env });
  let buf = '';
  const waiting = [];
  p.stdout.on('data', (d) => {
    buf += d;
    for (let i; (i = buf.indexOf('\n')) >= 0;) {
      const line = buf.slice(0, i);
      buf = buf.slice(i + 1);
      waiting.shift()(JSON.parse(line));
    }
  });
  let id = 0;
  const raw = (s) => new Promise((r) => { waiting.push(r); p.stdin.write(s + '\n'); });
  return {
    raw,
    call: async (name, a) => (await raw(JSON.stringify({ jsonrpc: '2.0', id: ++id, method: 'tools/call', params: { name, arguments: a } }))).result,
    end: () => p.stdin.end(),
  };
}
const said = (r) => r.content[0].text;

await t('local assistant: password is created without being shown', async () => {
  const s = mcp();
  const r = await s.call('create_secret_link', { generate: true, copies: 2, expires_in: '1h' });
  assert.equal(r.isError, false, said(r));
  const links = said(r).split('\n').slice(0, 2);
  links.forEach((l) => assert.match(l, LINK));
  const a = await s.call('open_secret_link', { url: links[0] });
  const file = /saved in (.*?\.txt)/.exec(said(a))[1];
  const made = readFileSync(file, 'utf8');
  assert.equal(made.length, 20);
  assert.ok(!said(r).includes(made) && !said(a).includes(made));
  assert.equal(statSync(file).mode & 0o777, 0o600);
  assert.equal(statSync(path.dirname(file)).mode & 0o777, 0o700);
  assert.equal(run(['open', links[1]]).stdout, made);
  s.end();
});
await t('local assistant: files stay off limits unless allowed', async () => {
  const dir = path.join(home, 'ok');
  mkdirSync(dir);
  mkdirSync(path.join(home, 'okay'));
  writeFileSync(path.join(dir, 'a.txt'), 'allowed');
  writeFileSync(path.join(home, 'other.txt'), 'no');
  writeFileSync(path.join(home, 'okay', 'b.txt'), 'no');
  writeFileSync(path.join(dir, 'bin'), Buffer.from([0xff, 0xfe, 0]));
  symlinkSync(path.join(home, 'other.txt'), path.join(dir, 'link'));
  const off = mcp();
  assert.equal((await off.call('create_secret_link', { file: path.join(dir, 'a.txt') })).isError, true);
  off.end();
  linkSync(path.join(home, 'other.txt'), path.join(dir, 'hard'));
  spawnSync('mkfifo', [path.join(dir, 'pipe')]);
  mkdirSync(path.join(home, '.hidden'));
  mkdirSync(path.join(home, '..odd'));
  writeFileSync(path.join(dir, '.env'), 'no');
  mkdirSync(path.join(dir, '.git'));
  writeFileSync(path.join(dir, '.git', 'config'), 'no');
  for (const f of [home, path.dirname(home), '/', home.toUpperCase(), path.join(home, '.hidden'), path.join(home, '..odd'), path.join(home, 'none')]) {
    assert.equal(run(['mcp', '--allow-files', f]).status, 1, f);
  }
  const on = mcp(['--allow-files', dir]);
  const good = await on.call('create_secret_link', { file: path.join(dir, 'a.txt') });
  assert.equal(run(['open', said(good).split('\n')[0]]).stdout, 'allowed');
  for (const f of [path.join(home, 'other.txt'), dir + '/../other.txt', path.join(dir, 'link'), path.join(dir, 'hard'), path.join(dir, 'pipe'), path.join(dir, '.env'), path.join(dir, '.git', 'config'), path.join(home, 'okay', 'b.txt'), dir, path.join(dir, 'bin'), dir + '/none', '/etc/hosts']) {
    assert.equal((await on.call('create_secret_link', { file: f })).isError, true, f);
  }
  on.end();
});
await t('local assistant: bad input never stops the server', async () => {
  const s = mcp();
  assert.equal((await s.raw('{oops')).error.code, -32700);
  assert.equal((await s.raw('null')).error.code, -32600);
  assert.equal((await s.raw('5')).error.code, -32600);
  assert.equal((await s.raw('{"jsonrpc":"2.0","id":1,"method":"tools/call","params":null}')).error.code, -32602);
  for (const a of [{}, { text: 5 }, { text: 'a', generate: true }, { text: 'a', generate: 'false' }, { generate: 'true' }, { generate: 1 }, { text: 'a', extra: 1 }, { text: 'a', expires_in: '__proto__' }, { text: 'a', copies: 99 }, { generate: true, password_length: 3 }, null, 'x', []]) {
    assert.equal((await s.call('create_secret_link', a)).isError, true, JSON.stringify(a));
  }
  for (const a of [{}, null, { url: 'x', extra: 1 }, { url: 5 }, { url: 'x' }, { url: 'file:///etc/passwd' }]) assert.equal((await s.call('open_secret_link', a)).isError, true);
  const d = await s.raw(JSON.stringify({ jsonrpc: '2.0', id: 9, method: 'server/discover', params: { _meta: { 'io.modelcontextprotocol/protocolVersion': NOW } } }));
  assert.equal(d.result.resultType, 'complete');
  s.end();
});

console.log(`${n} passed`);
