<?php
declare(strict_types=1);
require __DIR__ . '/lib/bootstrap.php';
require __DIR__ . '/lib/layout.php';
ot_security_headers();

$id = (string) ($_GET['id'] ?? '');
if (!preg_match('#^[A-Za-z0-9_-]{1,32}$#', $id)) {
    $id = '';
}

ot_head(
    'A private note for you | BurnSlip',
    'Encrypted, and readable once. Nothing to install and no sign-up. Not expecting it? Check with the sender before you open it.',
    ['private' => true, 'image' => 'og-private.png', 'imageAlt' => 'BurnSlip. A private note for you. Encrypted. Opens once. Nothing to install.']
);
ot_nav('');
?>
  <main id="main" class="hero-band reveal-page"><div class="wrap">
    <div class="home-grid">
    <aside class="hero reveal-side" aria-label="About this link">
      <p class="eyebrow"><span class="eyebrow-dot" aria-hidden="true"></span>Private link &middot; One view</p>
      <p class="side-title">Sent privately, readable <em>only once.</em></p>
      <p class="lede">Someone used BurnSlip to send you something sensitive instead of pasting it into email or chat.</p>

      <ul class="assurance" aria-label="How this link works">
        <li class="assure">
          <span class="assure-icon" aria-hidden="true"><svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="4" y="11" width="16" height="10" rx="2"/><path d="M8 11V7a4 4 0 0 1 8 0v4"/></svg></span>
          <div><h3>Unlocked on your device</h3>
          <p>The key is in your link and never reaches our server. We can&rsquo;t read it.</p></div>
        </li>
        <li class="assure">
          <span class="assure-icon" aria-hidden="true"><svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7S2 12 2 12z"/><circle cx="12" cy="12" r="3"/><path d="M3 3l18 18"/></svg></span>
          <div><h3>One view, then gone</h3>
          <p>Revealing it deletes it from our server in the same moment.</p></div>
        </li>
        <li class="assure">
          <span class="assure-icon" aria-hidden="true"><svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><rect x="9" y="9" width="12" height="12" rx="2"/><path d="M5 15H4a1 1 0 0 1-1-1V4a1 1 0 0 1 1-1h10a1 1 0 0 1 1 1v1"/></svg></span>
          <div><h3>Copy it before you leave</h3>
          <p>Save it somewhere safe. Refreshing the page won&rsquo;t bring it back.</p></div>
        </li>
      </ul>
      <p class="stat-line">Need to send one back? <a href="/">Create your own secret link</a>.</p>
    </aside>

    <div class="tool">
    <section class="card slip reveal-card" id="reveal" data-id="<?= htmlspecialchars($id, ENT_QUOTES, 'UTF-8') ?>">
      <?= ot_logo('light', 36, 'BurnSlip') ?>


      <div id="r-intro">
        <span class="medallion" aria-hidden="true"><svg viewBox="0 0 24 24" width="26" height="26" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="4" y="11" width="16" height="10" rx="2"/><path d="M8 11V7a4 4 0 0 1 8 0v4"/></svg></span>
        <h1>Someone shared a secret with you.</h1>
        <p class="result-note">
          You can view this <strong>once</strong>. Once you reveal it, it&rsquo;s deleted from BurnSlip
          and the link stops working, so be ready to copy it.
        </p>
        <button type="button" id="reveal-btn" class="btn btn-primary btn-lg">
          <span class="btn-label">Reveal secret</span>
        </button>

        <div id="r-pass-wrap" class="pass-wrap hidden">
          <label class="field-label" for="r-pass">This secret is passphrase-protected</label>
          <input type="text" id="r-pass" autocomplete="off" spellcheck="false"
            placeholder="Enter the passphrase you were given">
          <button type="button" id="unlock-btn" class="btn btn-primary">Unlock secret</button>
        </div>

        <p class="error" id="r-error" role="alert"></p>
        <p class="who">BurnSlip is a free service from Champlin Enterprises. We&rsquo;ll never ask you to sign in, pay or download anything. <a href="/safe#received" target="_blank" rel="noopener noreferrer">Is this safe?<span class="sr"> (opens in a new tab)</span></a></p>
      </div>

      <div id="r-reveal" class="hidden">
        <span class="result-badge badge-done">Read and burned</span>
        <h1>Here&rsquo;s the secret.</h1>
        <p class="result-note">
          This link won&rsquo;t open again. Copy the secret somewhere safe now.
        </p>
        <textarea id="r-secret" rows="6" readonly autocomplete="off" spellcheck="false" aria-label="The secret"></textarea>
        <button type="button" id="r-copy" class="btn btn-primary btn-block">Copy</button>
        <p class="send-own">Copied it? <a href="/" target="_blank" rel="noopener">Send your own secret<span class="sr"> (opens in a new tab, so this secret stays on screen)</span></a>, free and with no account.</p>
      </div>

      <div id="r-gone" class="hidden">
        <span class="medallion medallion-muted" aria-hidden="true"><svg viewBox="0 0 24 24" width="26" height="26" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="9"/><path d="M5.6 5.6l12.8 12.8"/></svg></span>
        <span class="result-badge badge-gone">Nothing here</span>
        <h1>This secret is gone.</h1>
        <p class="result-note">
          This link has expired or was already opened. Ask the sender for a new link.
        </p>
        <a href="/" class="btn btn-primary btn-block">Send your own secret</a>
      </div>

      <p class="card-foot" id="r-foot"><svg viewBox="0 0 24 24" width="13" height="13" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="4" y="11" width="16" height="10" rx="2"/><path d="M8 11V7a4 4 0 0 1 8 0v4"/></svg> Decrypted in your browser with the key in your link.</p>
    </section>
    </div>
    </div>
  </div></main>
<?php
ot_footer();
?>
  <script src="/assets/crypto.js?v=<?= OT_VERSION ?>"></script>
  <script src="/assets/reveal.js?v=<?= OT_VERSION ?>"></script>
</body>
</html>
