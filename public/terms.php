<?php
declare(strict_types=1);
require __DIR__ . '/lib/bootstrap.php';
require __DIR__ . '/lib/layout.php';
ot_security_headers();

ot_head(
    'Terms | BurnSlip',
    'The terms for using BurnSlip: what it does, what it is not for, and what we are and are not responsible for.',
    ['path' => '/terms']
);
ot_jsonld();
ot_nav('terms');
?>
  <main id="main">
    <section class="hero-band page-hero">
      <div class="wrap">
        <h1>Terms</h1>
        <p class="lede">BurnSlip is free. These are the rules for using it, and the limits on what we can promise.</p>
      </div>
    </section>
    <div class="wrap docs-grid">
      <nav class="toc" aria-label="On this page">
        <a href="#agree">Using BurnSlip</a>
        <a href="#not">What it&rsquo;s not for</a>
        <a href="#yours">Your part</a>
        <a href="#service">The service</a>
        <a href="#liability">Our responsibility</a>
        <a href="#code">The code and the name</a>
        <a href="#law">Law and changes</a>
      </nav>
      <article class="prose">
        <h2 id="agree">Using BurnSlip</h2>
        <p>BurnSlip is run by Champlin Enterprises, LLC (&ldquo;we&rdquo;). It sends a piece of text as a link that opens once. By using the website, the AI connector or the tool for your own computer with our service, you agree to these terms. If you don&rsquo;t agree, please don&rsquo;t use it.</p>

        <h2 id="not">What it&rsquo;s not for</h2>
        <p>Don&rsquo;t use BurnSlip to:</p>
        <ul>
          <li>break the law, or help someone else break it</li>
          <li>send malware, stolen information, threats or anything meant to harm or deceive someone</li>
          <li>open links that weren&rsquo;t meant for you</li>
          <li>overload the service, get around its limits or disrupt it for others</li>
        </ul>
        <p>We may block anyone who does. Security research is welcome within our <a href="https://github.com/Kevinchamplin/burnslip/security/policy" rel="noopener">security policy</a>.</p>

        <h2 id="yours">Your part</h2>
        <ul>
          <li>What you send is yours, and you&rsquo;re responsible for it. Send only what you have the right to share.</li>
          <li>Send the link to the right person. The first person to open it gets the secret.</li>
          <li>Keep your own copy of anything you can&rsquo;t afford to lose. We can&rsquo;t read, recover or resend a secret.</li>
          <li>If you work under rules about sensitive information, such as health or payment records, it&rsquo;s up to you to decide whether BurnSlip meets them.</li>
        </ul>
        <p>Our <a href="/privacy">privacy page</a> says what we keep, and <a href="/docs#limits">Honest limits</a> says what BurnSlip can&rsquo;t protect you from.</p>

        <h2 id="service">The service</h2>
        <p>BurnSlip is provided &ldquo;as is&rdquo; and &ldquo;as available,&rdquo; without warranties of any kind. We work to keep it safe and running, but we can&rsquo;t promise it will never fail, lose a secret or be unavailable. We may change it or stop offering it.</p>

        <h2 id="liability">Our responsibility</h2>
        <p>As far as the law allows, Champlin Enterprises, LLC isn&rsquo;t liable for damages that come from using BurnSlip or not being able to use it, including a secret that was lost, opened by the wrong person or copied by its reader. Some places don&rsquo;t allow limits like these, so parts of this may not apply to you.</p>

        <h2 id="code">The code and the name</h2>
        <p>The <a href="https://github.com/Kevinchamplin/burnslip" rel="noopener">code</a> is open source under the MIT license, which covers how you may use it. The BurnSlip name, logo and artwork belong to Champlin Enterprises, LLC and aren&rsquo;t part of that license.</p>

        <h2 id="law">Law and changes</h2>
        <p>The laws of the State of Illinois apply to these terms, and any dispute will be decided by the courts of Illinois. If we change the terms, we&rsquo;ll change the date below. Using BurnSlip after that means you accept them.</p>
        <p>Questions? <a href="https://champlinenterprises.com/contact" rel="noopener">Send us a message</a>.</p>
        <p>Last updated December 26, 2026.</p>
      </article>
    </div>
  </main>
<?php ot_footer(); ?>
</body>
</html>
