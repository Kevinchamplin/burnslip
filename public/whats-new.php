<?php
declare(strict_types=1);
require __DIR__ . '/lib/bootstrap.php';
require __DIR__ . '/lib/layout.php';
ot_security_headers();

ot_head("What's new | BurnSlip", 'Updates to BurnSlip, the free way to send a secret that burns after reading.', ['path' => '/whats-new']);
ot_jsonld();
ot_nav('news');
?>
  <main id="main">
    <section class="hero-band page-hero">
      <div class="wrap">
        <h1>What&rsquo;s new</h1>
        <p class="lede">Every update to BurnSlip, in plain words.</p>
      </div>
    </section>
    <div class="wrap releases">
      <section class="release">
        <h2>Open source, and a plugin for Claude Code</h2>
        <p class="release-date">December 2026</p>
        <ul>
          <li>The <a href="https://github.com/Kevinchamplin/burnslip" rel="noopener">code</a> is now under the MIT license, so anyone can use and build on it.</li>
          <li>A <a href="/ai#coding">Claude Code plugin</a> that adds BurnSlip in two commands.</li>
          <li>A <a href="/privacy">privacy page</a> that says what we keep, and for how long.</li>
        </ul>
      </section>
      <section class="release">
        <h2>BurnSlip works with your AI</h2>
        <p class="release-date">December 2026</p>
        <ul>
          <li><a href="/ai">Connect Claude, ChatGPT, Grok and others</a>. They can start a secure share without ever seeing the secret.</li>
          <li>A button that generates a strong password in your browser.</li>
          <li>A tool for your own computer, and the full source code in public.</li>
          <li>A clearer preview when you send a link, so the person getting it knows what it is.</li>
        </ul>
      </section>
      <section class="release">
        <h2>Stronger security</h2>
        <p class="release-date">December 2026</p>
        <ul>
          <li>Only someone with the whole link can open or destroy a secret. A cut-off link says so and leaves it unopened.</li>
          <li>Secrets are padded, so their stored size doesn&rsquo;t hint at a password&rsquo;s length.</li>
          <li>The key leaves the address bar and browser history as soon as a secret is opened.</li>
        </ul>
      </section>
      <section class="release">
        <h2>OneTime is now BurnSlip</h2>
        <p class="release-date">December 2026</p>
        <ul>
          <li>A new name, a new logo and our own address, burnslip.com.</li>
          <li>Links you already sent still open. The old address brings people here.</li>
          <li>New guides for sending passwords, API keys and private notes.</li>
          <li>After reading a secret, you can start your own without losing the one on screen.</li>
        </ul>
      </section>
      <section class="release">
        <h2>First release</h2>
        <p class="release-date">June 2, 2026</p>
        <ul>
          <li>Links that open once, encrypted in your browser.</li>
          <li>Expiry from 5 minutes to 7 days.</li>
          <li>An optional passphrase for sensitive secrets.</li>
        </ul>
      </section>
    </div>
  </main>
<?php ot_footer(); ?>
</body>
</html>
