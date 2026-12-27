<?php
declare(strict_types=1);
require __DIR__ . '/lib/bootstrap.php';
require __DIR__ . '/lib/layout.php';
ot_security_headers();

$created = ot_stat('created');
$faq = [
    'Is BurnSlip really free?' =>
        'Yes. There is no account, no trial and no ads. Champlin Enterprises runs it because we use it ourselves.',
    'Can you read what I send?' =>
        'No. Your browser scrambles the secret before it leaves your device. The key stays in the link, after the # sign, and browsers never send that part to a server.',
    'What if nobody opens the link?' =>
        'It burns by itself when the time you picked runs out, from 5 minutes to 7 days.',
    'What if the wrong person opens it?' =>
        'The first person to open it sees it. For anything important, add a passphrase and share that a different way, such as a phone call.',
];

ot_head(
    'BurnSlip: send a password or secret that burns after reading',
    'Paste a password, API key or private note and get a link that opens once, then deletes itself. Encrypted in your browser. Free, no account.',
    ['path' => '/']
);
ot_jsonld([ot_faq_node($faq, '/')]);
ot_nav('home');

$ttlOptions = '';
foreach (OT_TTL_OPTIONS as $sec => $label) {
    $selected = $sec === OT_DEFAULT_TTL ? ' selected' : '';
    $ttlOptions .= '<option value="' . $sec . '"' . $selected . '>' . htmlspecialchars($label) . '</option>';
}
?>
  <main id="main">
    <section class="hero-band">
    <div class="wrap home-grid">
    <div class="hero">
      <h1 class="tagline"><span>One link.</span> <span>One look.</span> <em>Gone.</em></h1>
      <p class="lede">
        Send a password, a key or a private note as a link that opens once.
        It burns after reading.
      </p>
      <ul class="points">
        <li><strong>We can&rsquo;t read it.</strong> It&rsquo;s encrypted before it leaves your device.</li>
        <li><strong>No account.</strong> Not for you, not for the person you send it to.</li>
        <li><strong>Free.</strong> No ads and no tracking scripts.</li>
      </ul>
<?php if ($created >= 1000): ?>
      <p class="stat-line"><strong><?= number_format($created) ?></strong> secrets sent so far.</p>
<?php endif; ?>
    </div>

    <div class="tool">
    <section class="card slip" id="panel-create" aria-label="Create a secret link">
      <form id="create-form" novalidate>
        <p class="handoff hidden" id="handoff" role="status"></p>
        <div class="label-row">
          <label class="field-label" for="secret">Your secret</label>
          <button type="button" id="gen-btn" class="text-btn">Generate a password</button>
        </div>
        <textarea id="secret" name="secret" rows="5" autocomplete="off" spellcheck="false"
          placeholder="Paste the password, key, or note you need to send&hellip;"></textarea>

        <div class="controls">
          <div class="control">
            <label class="field-label" for="ttl">Expires after</label>
            <select id="ttl" name="ttl"><?= $ttlOptions ?></select>
          </div>
          <button type="submit" id="create-btn" class="btn btn-primary">
            <span class="btn-label">Get my link</span>
          </button>
        </div>

        <div class="label-row under-row">
          <button type="button" id="adv-toggle" class="text-btn" aria-expanded="false" aria-controls="adv-panel">Add a passphrase</button>
          <span class="char-count" id="char-count">0 / 100,000</span>
        </div>
        <div id="adv-panel" class="adv-panel hidden">
          <label class="field-label" for="passphrase">Passphrase (optional)</label>
          <input type="text" id="passphrase" name="passphrase" autocomplete="off" spellcheck="false"
            placeholder="Recipient must type this to unlock">
          <p class="hint">
            Adds a second layer: the link alone won&rsquo;t open the secret without this passphrase.
            Share it through a different channel than the link. The recipient gets one reveal,
            but can retry the passphrase if they mistype it.
          </p>
        </div>

        <p class="error" id="create-error" role="alert"></p>
      </form>
      <p class="card-foot"><svg viewBox="0 0 24 24" width="13" height="13" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="4" y="11" width="16" height="10" rx="2"/><path d="M8 11V7a4 4 0 0 1 8 0v4"/></svg> Encrypted on this device before anything is sent.</p>
    </section>

    <section class="card slip result hidden" id="panel-result">
      <div class="result-head">
        <?= ot_logo('light', 36, 'BurnSlip') ?>

        <span class="result-badge">Link ready</span>
        <h2>Send this link.</h2>
      </div>
      <p class="result-note">
        The first person who opens this link can read your secret, so send it only to the
        intended recipient and don&rsquo;t test it yourself.
      </p>
      <div class="link-row">
        <input type="text" id="secret-link" readonly autocomplete="off" spellcheck="false" aria-label="Your one-time secret link">
        <button type="button" id="copy-btn" class="btn btn-primary">Copy link</button>
      </div>
      <p class="result-expiry-line muted">
        If it&rsquo;s never opened, it burns by itself on <strong id="result-expiry"></strong>.
      </p>
      <button type="button" id="again-btn" class="btn btn-ghost">Create another</button>
    </section>
    </div>
    </div>
    </section>

    <section class="wrap steps-section" aria-labelledby="steps-h">
      <h2 id="steps-h">Three steps, about ten seconds</h2>
      <ol class="steps">
        <li><h3>Paste it</h3><p>Your browser scrambles the secret and puts the only key in your link.</p></li>
        <li><h3>Send the link</h3><p>Text, email or chat all work. The message holds only a link, never the secret.</p></li>
        <li><h3>It burns</h3><p>They press Reveal, copy it, and it&rsquo;s deleted from our server in the same moment.</p></li>
      </ol>
    </section>

    <section class="trust-band" aria-labelledby="trust-h">
      <div class="wrap trust-grid">
        <div>
          <h2 id="trust-h">Even we can&rsquo;t open it</h2>
          <p class="trust-lede">You&rsquo;re about to send something private. You should know what happens to it.</p>
          <dl class="proof">
            <div><dt>What you type</dt><dd>Maple-Tuesday-88</dd></div>
            <div><dt>What reaches us</dt><dd class="proof-locked">kQ7v0XzR2mYt9LwB4sNcUe1pHj6aGf8D&hellip;</dd></div>
          </dl>
          <p class="proof-note">An example. The real thing is even longer.</p>
        </div>
        <div>
          <ul class="reasons">
            <li><h3>Locked before it leaves you</h3><p>Your browser scrambles your secret. The only key is in the link you send, and it never reaches us.</p></li>
            <li><h3>Gone after one look</h3><p>Once it&rsquo;s opened, we delete it from BurnSlip. If nobody opens it, it expires.</p></li>
            <li><h3>Don&rsquo;t take our word for it</h3><p>Our <a href="https://github.com/Kevinchamplin/burnslip" rel="noopener">code is public</a>, so anyone can check how it works.</p></li>
            <li><h3>Made by people you can reach</h3><p><a href="https://champlinenterprises.com" rel="noopener">Champlin Enterprises</a> in Chicago built BurnSlip to send passwords to our own clients.</p></li>
          </ul>
          <a class="btn btn-cream" href="/safe">Is it safe? The plain answer</a>
        </div>
      </div>
    </section>

    <section class="tint-band" aria-labelledby="cmp-h">
      <div class="wrap split-section">
        <div>
          <h2 id="cmp-h">A texted password sticks around for years</h2>
          <p>It sits in both histories, on every synced device, until someone remembers to delete it. A used BurnSlip is just a dead link.</p>
        </div>
        <div class="threads" role="img" aria-label="Two messages a year later. The texted password is still readable. The BurnSlip link says the secret is gone.">
          <p class="thread-when">A year later</p>
          <p class="bubble">wifi password is <b>Maple-Tuesday-88</b></p>
          <p class="thread-note">Still readable by anyone who gets into the account</p>
          <p class="bubble bubble-burn">burnslip.com/s/9fKx&hellip;</p>
          <p class="thread-note">This secret is gone</p>
        </div>
      </div>
    </section>

    <section class="wrap uses-section" aria-labelledby="uses-h">
      <h2 id="uses-h">Some things should only be read once.</h2>
      <div class="uses">
        <?php foreach (ot_uses() as $slug => $u): ?>
        <a class="use" href="/<?= $slug ?>"><h3><?= htmlspecialchars($u['nav']) ?></h3><p><?= htmlspecialchars($u['lede']) ?></p></a>
        <?php endforeach; ?>
      </div>
    </section>

    <section class="ai-band" aria-labelledby="ai-h">
      <div class="wrap ai-row">
        <div>
          <h2 id="ai-h">Ask your AI to send it</h2>
          <p>Claude, ChatGPT, Grok and other assistants can start a BurnSlip for you. The password stays out of the chat.</p>
        </div>
        <a class="btn btn-lg btn-cream" href="/ai">Connect your assistant</a>
      </div>
    </section>

    <section class="ember-band" aria-labelledby="faq-h">
      <div class="wrap split-section">
        <div>
          <h2 id="faq-h">Fair questions</h2>
          <p>You&rsquo;re trusting us with something private. <a href="/safe">See why it&rsquo;s safe</a>, or <a href="/docs">exactly how it works</a>, limits included.</p>
        </div>
        <div class="faq">
          <?php foreach ($faq as $q => $a): ?>
          <details><summary><?= htmlspecialchars($q) ?></summary><p><?= htmlspecialchars($a) ?></p></details>
          <?php endforeach; ?>
        </div>
      </div>
    </section>
  </main>
<?php
ot_footer();
?>
  <script src="/assets/crypto.js?v=<?= OT_VERSION ?>"></script>
  <script src="/assets/home.js?v=<?= OT_VERSION ?>"></script>
</body>
</html>
