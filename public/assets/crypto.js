/* BurnSlip: client-side crypto. AES-GCM 256. Keys are generated, used, and held
 * entirely in the browser; the raw key (or passphrase salt) travels only in the
 * URL fragment, which browsers never send to the server.
 *
 * Fragment formats:
 *   k<key>, p<salt>    first format: bare text, PBKDF2 at 250,000 rounds
 *   2k<key>, 2p<salt>  current: text padded so its length is hidden, 600,000 rounds
 * Links in the first format must keep opening until the last one has expired. */
window.OT = (function () {
  const enc = new TextEncoder();
  const dec = new TextDecoder('utf-8', { ignoreBOM: true });
  const PAD = 256;

  // 4-byte length, the text, then zeros up to the next 256 bytes. Without this the
  // size of the stored blob would tell us how long the password is.
  function frame(text) {
    const bytes = enc.encode(text);
    const out = new Uint8Array(Math.ceil((bytes.length + 4) / PAD) * PAD);
    new DataView(out.buffer).setUint32(0, bytes.length);
    out.set(bytes, 4);
    return out;
  }
  function unframe(buf) {
    const n = new DataView(buf).getUint32(0);
    if (n > buf.byteLength - 4) throw new Error('bad frame');
    return new Uint8Array(buf, 4, n);
  }

  function bufToB64(buf) {
    const bytes = new Uint8Array(buf);
    let bin = '';
    for (let i = 0; i < bytes.length; i++) bin += String.fromCharCode(bytes[i]);
    return btoa(bin);
  }
  function b64ToBuf(b64) {
    const bin = atob(b64);
    const bytes = new Uint8Array(bin.length);
    for (let i = 0; i < bin.length; i++) bytes[i] = bin.charCodeAt(i);
    return bytes.buffer;
  }
  function bufToB64url(buf) {
    return bufToB64(buf).replace(/\+/g, '-').replace(/\//g, '_').replace(/=+$/, '');
  }
  function b64urlToBuf(s) {
    s = s.replace(/-/g, '+').replace(/_/g, '/');
    while (s.length % 4) s += '=';
    return b64ToBuf(s);
  }

  return {
    bufToB64, b64ToBuf, bufToB64url, b64urlToBuf,

    randomBytes(n) {
      return crypto.getRandomValues(new Uint8Array(n));
    },
    genKey() {
      return crypto.subtle.generateKey({ name: 'AES-GCM', length: 256 }, true, ['encrypt', 'decrypt']);
    },
    exportRaw(key) {
      return crypto.subtle.exportKey('raw', key);
    },
    importRaw(buf) {
      return crypto.subtle.importKey('raw', buf, { name: 'AES-GCM' }, false, ['encrypt', 'decrypt']);
    },
    async deriveKey(passphrase, saltBuf, version) {
      const base = await crypto.subtle.importKey('raw', enc.encode(passphrase), 'PBKDF2', false, ['deriveKey']);
      return crypto.subtle.deriveKey(
        { name: 'PBKDF2', salt: saltBuf, iterations: version === 2 ? 600000 : 250000, hash: 'SHA-256' },
        base,
        { name: 'AES-GCM', length: 256 },
        false,
        ['encrypt', 'decrypt']
      );
    },
    encrypt(key, ivBuf, plaintext) {
      return crypto.subtle.encrypt({ name: 'AES-GCM', iv: ivBuf }, key, frame(plaintext));
    },
    async decrypt(key, ivBuf, ctBuf, version) {
      const pt = await crypto.subtle.decrypt({ name: 'AES-GCM', iv: ivBuf }, key, ctBuf);
      return dec.decode(version === 2 ? unframe(pt) : pt);
    },

    // Shows the server we hold the whole link without telling it the key: a one-way hash
    // of the part after the #. The server keeps only a hash of this.
    async proof(fragment) {
      return bufToB64url(await crypto.subtle.digest('SHA-256', enc.encode('burnslip-open-v1:' + fragment)));
    },
    parseFragment(hash) {
      // 32 key bytes or 16 salt bytes. A cut-off link must fail here, before anything is opened.
      const m = /^#?(2?)(?:(k)([A-Za-z0-9_-]{43})|(p)([A-Za-z0-9_-]{22}))$/.exec(hash || '');
      return m ? { version: m[1] ? 2 : 1, mode: m[2] || m[4], payload: m[3] || m[5] } : null;
    },

    supported() {
      return !!(window.crypto && window.crypto.subtle && window.TextEncoder);
    },
  };
})();
