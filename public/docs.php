<?php
declare(strict_types=1);
require __DIR__ . '/lib/bootstrap.php';
require __DIR__ . '/lib/layout.php';
ot_security_headers();

ot_head(
    'How BurnSlip works | One-time secret links explained',
    'How BurnSlip keeps a secret private: AES-256 encryption in your browser, a key that never reaches our server, and deletion after one view.',
    ['path' => '/docs']
);
ot_jsonld([ot_faq_node([
    'How does a one-time secret link work?' =>
        'You paste a secret and BurnSlip encrypts it in your browser, then gives you a link. The first time someone reveals it, the secret is shown once and deleted from the server.',
    'Is it safe to send a password as a link?' =>
        'It is safer than sending the password itself. The secret is encrypted end to end and deleted after one view, so it is not left in chat or email. Send the link to the right person, and add a passphrase for sensitive secrets.',
    'How long does a BurnSlip link last?' =>
        'You choose how long an unopened link survives, from 5 minutes to 7 days. Once it is revealed, it is deleted immediately.',
])]);
ot_nav('docs');
?>
  <main id="main">
    <section class="hero-band page-hero">
      <div class="wrap">
        <h1>How BurnSlip works</h1>
        <p class="lede">What happens to your secret, in plain words. Including what we can&rsquo;t protect you from.</p>
      </div>
    </section>
    <div class="wrap docs-grid">
      <nav class="toc" aria-label="On this page">
        <a href="#encrypted">Locked in your browser</a>
        <a href="#burns">Deleted after one view</a>
        <a href="#passphrase">Adding a passphrase</a>
        <a href="#stored">What we store</a>
        <a href="#limits">Honest limits</a>
        <a href="#who">Who runs it</a>
      </nav>
      <article class="prose">
        <h2 id="encrypted">Locked in your browser</h2>
        <p>Before your secret leaves your device, your browser encrypts it with <strong>AES-256-GCM</strong>, using its built-in Web Crypto tools. The key is made on your device and placed in the link after the <code>#</code> sign.</p>
        <div class="callout"><p><strong>The key never reaches our server.</strong> Browsers don&rsquo;t send the part of a link after <code>#</code>. We receive a scrambled blob and nothing that can unscramble it. It&rsquo;s padded first, so its size doesn&rsquo;t give away how long a password is.</p></div>

        <h2 id="burns">Deleted after one view</h2>
        <p>When someone presses Reveal, we hand over the scrambled secret and delete it in the same step. Anyone who opens the link after that sees &ldquo;This secret is gone.&rdquo; The key is also removed from the address bar, so it doesn&rsquo;t stay in the browser&rsquo;s history.</p>
        <p>Link previews in chat apps load the page but don&rsquo;t press Reveal, so they don&rsquo;t use the link up. A link nobody opens is deleted when its time runs out, from 5 minutes to 7 days.</p>

        <h2 id="passphrase">Adding a passphrase</h2>
        <p>With a passphrase, the link alone isn&rsquo;t enough. The passphrase is mixed into the key in the browser (PBKDF2, 600,000 rounds), and we never receive it. Share it a different way from the link, such as a phone call.</p>

        <h2 id="stored">What we store</h2>
        <ul>
          <li>The scrambled secret, until it&rsquo;s opened or expires.</li>
          <li>Whether it needs a passphrase, and when it was made and expires.</li>
          <li>A one-way fingerprint of the link, so only someone holding the whole link can open the secret. It can&rsquo;t be turned back into the key.</li>
          <li>A count of links made and opened per network address each hour, to stop abuse. It&rsquo;s cleared within a few hours.</li>
          <li>Backups. The nightly database backup leaves out both the scrambled secrets and those counts. A nightly backup of the whole server, kept up to about six months, includes those counts, the logs and any scrambled secret still waiting to be opened, without its key.</li>
          <li>Standard web server logs for about 4 weeks, like almost every website: the network address, the time and the page, including the part of a link before <code>#</code>. They never contain your secret or its key.</li>
        </ul>
        <p>There are no ads, analytics scripts or requests to other companies on any page. If something breaks, an error report goes to our own tracker, without your address or the link. See our <a href="/privacy">privacy page</a>.</p>

        <h2 id="limits">Honest limits</h2>
        <ul>
          <li><strong>The first person to open the link gets the secret.</strong> If that&rsquo;s the wrong person, your recipient will find it gone. Change the password right away.</li>
          <li><strong>We can&rsquo;t recover anything.</strong> Once it&rsquo;s read or expired, it&rsquo;s gone from BurnSlip, and we don&rsquo;t bring secrets back from backups.</li>
          <li><strong>A reader can still copy what they see.</strong> BurnSlip clears the trail, not their screenshots.</li>
          <li><strong>You trust the page we serve.</strong> We can&rsquo;t unlock what&rsquo;s stored, but like any website, someone who took over our server could change the page itself. The code is <a href="https://github.com/Kevinchamplin/burnslip" rel="noopener">open source</a>, and the <a href="/ai#local">tool for your own computer</a> locks and opens secrets without our page.</li>
          <li><strong>Your device matters.</strong> If a computer is infected, no website can keep a secret typed on it.</li>
          <li><strong>It&rsquo;s for text,</strong> up to 100,000 characters. It doesn&rsquo;t send files.</li>
        </ul>

        <h2 id="who">Who runs it</h2>
        <p>BurnSlip is made by <a href="https://champlinenterprises.com" rel="noopener">Champlin Enterprises</a>, a software studio. We built it to send passwords to our own clients. It used to be called OneTime, and links made under that name still work.</p>
        <p><a class="btn btn-primary" href="/">Send a secret, free</a></p>
      </article>
    </div>
  </main>
<?php ot_footer(); ?>
</body>
</html>
