/* BurnSlip — reveal flow. Reads the key/salt from the URL fragment, burns the
 * secret server-side on reveal, then decrypts in-browser. */
(function () {
  const root = document.getElementById('reveal');
  if (!root) return;

  const id       = root.getAttribute('data-id') || '';
  const link     = OT.parseFragment(location.hash); // {version, mode: 'k' key | 'p' passphrase salt, payload}

  const elIntro    = document.getElementById('r-intro');
  const elGone     = document.getElementById('r-gone');
  const elReveal   = document.getElementById('r-reveal');
  const elBtn      = document.getElementById('reveal-btn');
  const elPassWrap = document.getElementById('r-pass-wrap');
  const elPass     = document.getElementById('r-pass');
  const elUnlock   = document.getElementById('unlock-btn');
  const elSecret   = document.getElementById('r-secret');
  const elErr      = document.getElementById('r-error');
  const elCopy     = document.getElementById('r-copy');
  const elFoot     = document.getElementById('r-foot');

  let cipher = null; // {ciphertext, iv} held in memory after the burn

  // The key has done its job once the secret is off the server, so take it out of
  // the address bar and this browser's history.
  function dropKeyFromAddress() {
    // The secret is already off the server here, so a failure must not stop it being shown.
    try { history.replaceState(null, '', location.pathname); } catch (e) { /* key stays in the address */ }
  }

  const INCOMPLETE = 'This link looks incomplete, so the secret has not been opened. Ask the sender to copy the whole link, including everything after the #.';
  const proof = link && OT.supported() ? OT.proof(location.hash.slice(1)) : null;

  function post(action) {
    return proof.then(function (p) {
      return fetch('/api.php?action=' + action, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ id: id, proof: p }),
      });
    });
  }

  function show(panel) {
    [elIntro, elGone, elReveal].forEach(function (p) { if (p) p.classList.add('hidden'); });
    if (panel) panel.classList.remove('hidden');
    elFoot.classList.toggle('hidden', panel === elGone); // nothing was decrypted there
  }

  if (!OT.supported()) {
    elErr.textContent = 'Your browser does not support the Web Crypto API. Please use a current browser.';
    return;
  }
  if (id && !link) { elErr.textContent = INCOMPLETE; elBtn.disabled = true; return; }
  if (!id) { show(elGone); return; }

  // Non-destructive existence check (does NOT burn the secret).
  post('status')
    .then(function (r) { return r.json(); })
    .then(function (s) {
      if (s.exists === false) { show(elGone); return; }
      if (s.error === 'wrong_key') { elErr.textContent = INCOMPLETE; elBtn.disabled = true; }
      show(elIntro);
    })
    .catch(function () { show(elIntro); });

  async function decryptAndShow(key) {
    const pt = await OT.decrypt(key, OT.b64ToBuf(cipher.iv), OT.b64ToBuf(cipher.ciphertext), link.version);
    elSecret.value = pt;
    show(elReveal);
    elSecret.focus();
    elSecret.select();
  }

  // Reveal = burn. After this the secret is gone from the server forever.
  elBtn.addEventListener('click', async function () {
    elErr.textContent = '';
    elBtn.disabled = true; elBtn.classList.add('loading');
    try {
      const res = await post('reveal');
      const data = await res.json();
      if (res.status === 429) { elErr.textContent = data.message; return; }
      if (data.error === 'wrong_key') { elErr.textContent = INCOMPLETE; return; }
      if (data.gone) { dropKeyFromAddress(); show(elGone); return; }
      if (!res.ok || !data.ciphertext) throw new Error('reveal failed');
      cipher = { ciphertext: data.ciphertext, iv: data.iv };
      dropKeyFromAddress();

      if (link.mode === 'p' || data.has_passphrase) {
        // Ciphertext is now in memory; let the recipient try the passphrase
        // (retries are local-only, the server copy is already destroyed).
        elBtn.classList.add('hidden');
        elPassWrap.classList.remove('hidden');
        elPass.focus();
      } else {
        const key = await OT.importRaw(OT.b64urlToBuf(link.payload));
        await decryptAndShow(key);
      }
    } catch (err) {
      elErr.textContent = 'Could not retrieve this secret. The link may be incomplete or it has already been viewed.';
    } finally {
      elBtn.disabled = false; elBtn.classList.remove('loading');
    }
  });

  if (elUnlock) {
    elUnlock.addEventListener('click', async function () {
      elErr.textContent = '';
      if (!cipher) return;
      const pass = elPass.value;
      if (!pass) { elErr.textContent = 'Enter the passphrase to unlock this secret.'; return; }
      elUnlock.disabled = true; elUnlock.classList.add('loading');
      try {
        const key = await OT.deriveKey(pass, OT.b64urlToBuf(link.payload), link.version);
        await decryptAndShow(key);
      } catch (err) {
        elErr.textContent = 'That passphrase did not unlock the secret. Check it and try again.';
      } finally {
        elUnlock.disabled = false; elUnlock.classList.remove('loading');
      }
    });
  }

  if (elCopy) {
    elCopy.addEventListener('click', async function () {
      try { await navigator.clipboard.writeText(elSecret.value); }
      catch (e) { elSecret.select(); document.execCommand('copy'); }
      const t = elCopy.textContent;
      elCopy.textContent = 'Copied';
      setTimeout(function () { elCopy.textContent = t; }, 1500);
    });
  }
})();
