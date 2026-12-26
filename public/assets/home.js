/* BurnSlip — create flow. Encrypts in-browser, sends only ciphertext + IV. */
(function () {
  const form = document.getElementById('create-form');
  if (!form) return;

  const secretEl    = document.getElementById('secret');
  const ttlEl       = document.getElementById('ttl');
  const passEl      = document.getElementById('passphrase');
  const btn         = document.getElementById('create-btn');
  const panelCreate = document.getElementById('panel-create');
  const panelResult = document.getElementById('panel-result');
  const linkEl      = document.getElementById('secret-link');
  const copyBtn     = document.getElementById('copy-btn');
  const errEl       = document.getElementById('create-error');
  const expiryEl    = document.getElementById('result-expiry');
  const charCount   = document.getElementById('char-count');
  const advToggle   = document.getElementById('adv-toggle');
  const advPanel    = document.getElementById('adv-panel');
  const againBtn    = document.getElementById('again-btn');
  const genBtn      = document.getElementById('gen-btn');
  const handoffEl   = document.getElementById('handoff');
  let made = '';        // the password we last generated. While the box still holds it, replacing it loses nothing
  let genLength = 20;
  const MAX = 100000;

  if (!OT.supported()) {
    errEl.textContent = 'Your browser does not support the Web Crypto API. Please use a current version of Chrome, Firefox, Safari, or Edge.';
    btn.disabled = true;
    return;
  }

  if (secretEl && charCount) {
    secretEl.addEventListener('input', function () {
      const n = secretEl.value.length;
      charCount.textContent = n.toLocaleString() + ' / ' + MAX.toLocaleString();
      charCount.classList.toggle('over', n > MAX);
    });
  }

  if (advToggle && advPanel) {
    advToggle.addEventListener('click', function () {
      const open = advPanel.classList.toggle('hidden');
      advToggle.setAttribute('aria-expanded', open ? 'false' : 'true');
    });
  }

  // No I, l, 1, O or 0: people do read these aloud and retype them. Same sets as cli/burnslip.mjs.
  const SETS = ['ABCDEFGHJKLMNPQRSTUVWXYZ', 'abcdefghijkmnopqrstuvwxyz', '23456789', '!#%+:=?@_-'];
  function generatePassword(length) {
    const all = SETS.join('');
    const fair = 256 - (256 % all.length); // bytes above this would favour some characters
    for (;;) {
      let p = '';
      while (p.length < length) {
        const b = OT.randomBytes(1)[0];
        if (b < fair) p += all[b % all.length];
      }
      if (SETS.every(function (s) { return Array.from(p).some(function (c) { return s.includes(c); }); })) return p;
    }
  }
  function fillPassword() {
    secretEl.value = made = generatePassword(genLength);
    secretEl.dispatchEvent(new Event('input'));
    genBtn.textContent = 'Generate another';
  }
  function holdsTheirText() { return secretEl.value !== '' && secretEl.value !== made; }

  genBtn.addEventListener('click', function () {
    if (holdsTheirText()) {
      errEl.textContent = 'Clear your text first, and we\u2019ll put a new password there.';
      return;
    }
    errEl.textContent = '';
    fillPassword();
    secretEl.focus(); secretEl.select();
  });

  // An assistant can send someone here with the options already set: /#expires=1h&generate=20
  // It can never fill in the secret itself, so nobody can be tricked into sending one.
  const EXPIRES = { '5m': 300, '1h': 3600, '1d': 86400, '3d': 259200, '7d': 604800 };
  function applyOptions() {
    const o = new URLSearchParams(location.hash.slice(1));
    const ttl = Object.prototype.hasOwnProperty.call(EXPIRES, o.get('expires')) ? EXPIRES[o.get('expires')] : 0;
    if (!ttl || holdsTheirText()) return; // never change the options on something they're already sending
    ttlEl.value = String(ttl);
    const length = parseInt(o.get('generate'), 10);
    const wants = length >= 12 && length <= 64;
    if (wants) { genLength = length; fillPassword(); }
    else { secretEl.value = ''; secretEl.dispatchEvent(new Event('input')); }
    handoffEl.textContent = wants
      ? 'Here\u2019s a new password, made in your browser. Save your own copy, then get the link.'
      : 'Type or paste your secret here. Don\u2019t put it in the chat you came from.';
    handoffEl.classList.remove('hidden');
  }
  window.addEventListener('hashchange', applyOptions);
  applyOptions();

  form.addEventListener('submit', async function (e) {
    e.preventDefault();
    errEl.textContent = '';
    const secret = secretEl.value;
    if (!secret) { errEl.textContent = 'Enter a secret to share first.'; return; }
    if (secret.length > MAX) { errEl.textContent = 'That secret is too large (max 100,000 characters).'; return; }

    btn.disabled = true; btn.classList.add('loading');
    try {
      const iv = OT.randomBytes(12);
      const passphrase = passEl ? passEl.value : '';
      let key, fragment, hasPass;

      if (passphrase) {
        const salt = OT.randomBytes(16);
        key = await OT.deriveKey(passphrase, salt.buffer, 2);
        fragment = '2p' + OT.bufToB64url(salt.buffer);
        hasPass = 1;
      } else {
        key = await OT.genKey();
        fragment = '2k' + OT.bufToB64url(await OT.exportRaw(key));
        hasPass = 0;
      }

      const ct = await OT.encrypt(key, iv.buffer, secret);

      const res = await fetch('/api.php?action=create', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({
          ciphertext: OT.bufToB64(ct),
          iv: OT.bufToB64(iv.buffer),
          ttl: parseInt(ttlEl.value, 10),
          has_passphrase: hasPass,
          proof: await OT.proof(fragment),
        }),
      });
      const data = await res.json();
      if (!res.ok) throw new Error(data.message || 'Could not create the link. Please try again.');

      linkEl.value = location.origin + '/s/' + data.id + '#' + fragment;
      const exp = new Date(data.expires_at * 1000);
      expiryEl.textContent = exp.toLocaleString();

      // wipe the plaintext from the page once the link exists
      secretEl.value = '';
      made = ''; genLength = 20; genBtn.textContent = 'Generate a password'; handoffEl.classList.add('hidden');
      if (passEl) passEl.value = '';
      if (charCount) charCount.textContent = '0 / ' + MAX.toLocaleString();

      panelCreate.classList.add('hidden');
      panelResult.classList.remove('hidden');
      linkEl.focus();
      linkEl.select();
    } catch (err) {
      errEl.textContent = err.message || 'Something went wrong. Please try again.';
    } finally {
      btn.disabled = false; btn.classList.remove('loading');
    }
  });

  if (copyBtn) {
    copyBtn.addEventListener('click', async function () {
      try { await navigator.clipboard.writeText(linkEl.value); }
      catch (e) { linkEl.select(); document.execCommand('copy'); }
      const t = copyBtn.textContent;
      copyBtn.textContent = 'Copied';
      setTimeout(function () { copyBtn.textContent = t; }, 1500);
    });
  }

  if (againBtn) {
    againBtn.addEventListener('click', function () {
      linkEl.value = '';
      panelResult.classList.add('hidden');
      panelCreate.classList.remove('hidden');
      secretEl.focus();
    });
  }
})();
