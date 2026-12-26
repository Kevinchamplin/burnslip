# Tests the local tool in a real terminal: hidden typing, pasting and hostile secrets.
#   python3 tests/terminal.py http://127.0.0.1:8977
import os, pty, select, subprocess, sys, tempfile, time

BASE = sys.argv[1] if len(sys.argv) > 1 else 'http://127.0.0.1:8977'
CLI = os.path.join(os.path.dirname(os.path.abspath(__file__)), '..', 'cli', 'burnslip.mjs')
ENV = {'PATH': os.environ['PATH'], 'HOME': tempfile.mkdtemp(), 'BURNSLIP_URL': BASE, 'TERM': 'xterm'}


def terminal(args, *keys):
    """Runs the tool in a terminal, sends each item in keys as one key press or paste, and returns all it showed."""
    pid, fd = pty.fork()
    if pid == 0:
        os.execvpe('node', ['node', CLI, *args], ENV)
    out, keys = b'', list(keys)
    end = time.time() + 20
    while time.time() < end:
        if select.select([fd], [], [], 0.25)[0]:
            try:
                got = os.read(fd, 65536)
            except OSError:
                break
            if not got:
                break
            out += got
        elif keys and b': ' in out:
            os.write(fd, keys.pop(0))
    else:
        raise SystemExit('timed out: %r' % out)
    os.waitpid(pid, 0)
    return out


def pipe(args, text):
    return subprocess.run(['node', CLI, *args], input=text, env=ENV, capture_output=True).stdout


def link(shown):
    return next(w for w in shown.split() if b'/s/' in w)


def check(name, got, want):
    if got != want:
        raise SystemExit('FAIL %s: %r is not %r' % (name, got, want))
    print('ok', name)


def typed(*keys):
    shown = terminal([], *keys)
    return pipe(['open'], link(shown)), shown


secret, shown = typed(b'a', b'b', b'x', b'\x7f', b'c', b'\x1b[D', b'\x1bOA', b'\x1b[1;5C', b'd', b'\r')
check('arrow keys are not part of the secret', secret, b'abcd')
check('typing is hidden', b'abcd' in shown, False)
check('an escape sequence in two pieces', typed(b'a', b'\x1b[', b'D', b'b', b'\r')[0], b'ab')
check('a marked paste keeps its lines', typed(b'\x1b[200~one\rtwo\rthree\x1b[201~', b'\r')[0], b'one\ntwo\nthree')
check('a line break copied with a password is dropped', typed(b'\x1b[200~word\r\x1b[201~', b'\r')[0], b'word')
check('an unmarked paste keeps its lines', typed(b'one\rtwo', b'\r')[0], b'one\ntwo')

hostile = b'x\x1b]52;c;aGk=\x07\x1b[2J\xc2\x9b31my\rz\ttab\n'
shown = terminal(['open', link(pipe([], hostile)).decode()])
check('an opened secret cannot control the terminal', any(c in shown for c in (b'\x1b', b'\x07', b'\xc2\x9b')), False)
check('and the reader is told', b'hidden control characters' in shown, True)

url = link(pipe([], b'pasted link'))
shown = terminal(['open'], url, b'\r')
check('open asks for the link', b'pasted link' in shown, True)
check('and hides it', url in shown, False)
print('all passed')
