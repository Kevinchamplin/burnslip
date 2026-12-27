<?php
declare(strict_types=1);
require __DIR__ . '/lib/bootstrap.php';
require __DIR__ . '/lib/layout.php';
ot_security_headers();

ot_head(
    'Is BurnSlip safe? The plain answer',
    'Why BurnSlip is a safer way to send a password than a text or email, who runs it, and what to watch for. No jargon.',
    ['path' => '/safe']
);
ot_jsonld();
ot_nav('safe');
?>
  <main id="main">
    <section class="hero-band page-hero">
      <div class="wrap">
        <h1>Is BurnSlip safe?</h1>
        <p class="lede">It&rsquo;s a much safer way to send a password than a text or an email. Here&rsquo;s why, and the few things to watch for.</p>
      </div>
    </section>
    <div class="wrap docs-grid">
      <nav class="toc" aria-label="On this page">
        <a href="#read">Can you read it?</a>
        <a href="#after">After it&rsquo;s opened</a>
        <a href="#wrong">The wrong person</a>
        <a href="#received">I got a link</a>
        <a href="#who">Who&rsquo;s behind it</a>
        <a href="#check">How to check</a>
      </nav>
      <article class="prose">
        <h2 id="read">Can you read what I send?</h2>
        <p><strong>No.</strong> Think of a locked box. Your browser locks your secret before it leaves your device, and the only key goes in the link you send. We hold the box for a while, but we never get the key.</p>

        <h2 id="after">What happens after it&rsquo;s opened?</h2>
        <p><strong>It&rsquo;s deleted from BurnSlip, and the link stops working.</strong> If nobody opens it, it&rsquo;s deleted after the time you picked, from 5 minutes to 7 days.</p>
        <p>Our server is backed up every night in case it fails. If your secret is still waiting then, the backup holds the locked box too, but never the key. <a href="/privacy">See everything we keep, and for how long</a>.</p>

        <h2 id="wrong">What if the wrong person gets the link?</h2>
        <p>Whoever opens it first sees the secret. If the right person finds it already gone, change that password right away.</p>
        <p>For anything important, <strong>add a passphrase</strong> and share it another way, such as a phone call. Then the link isn&rsquo;t enough on its own.</p>

        <h2 id="received">I got a BurnSlip link. Is it safe to open?</h2>
        <ul>
          <li>Check that the address starts with <strong>https://burnslip.com/</strong>.</li>
          <li>If you weren&rsquo;t expecting it, ask the sender first, in a way you already trust.</li>
          <li>We&rsquo;ll never ask you to sign in, pay or download anything to open one.</li>
          <li>We can&rsquo;t see what&rsquo;s inside. If a message asks for money or sends you to another website, be as careful as you would with any email.</li>
        </ul>

        <h2 id="who">Who&rsquo;s behind it?</h2>
        <p><a href="https://champlinenterprises.com" rel="noopener">Champlin Enterprises</a>, a software studio in Chicago. We built BurnSlip to send passwords to our own clients, and we use it ourselves. It&rsquo;s free, with no ads and no tracking scripts. Questions? <a href="https://champlinenterprises.com/contact" rel="noopener">Send us a message</a>.</p>

        <h2 id="check">How can I check any of this?</h2>
        <p>You don&rsquo;t have to take our word for it. <a href="https://github.com/Kevinchamplin/burnslip" rel="noopener">Our code is public</a>, so anyone technical can read exactly what it does. <a href="/docs">How it works</a> has the full details, and <a href="/docs#limits">Honest limits</a> covers what no tool like this can promise.</p>
        <p><a class="btn btn-primary" href="/">Send a secret, free</a></p>
      </article>
    </div>
  </main>
<?php ot_footer(); ?>
</body>
</html>
