<?php
declare(strict_types=1);
require __DIR__ . '/lib/bootstrap.php';
require __DIR__ . '/lib/layout.php';
ot_security_headers();

ot_head(
    'Privacy | BurnSlip',
    'What BurnSlip keeps, for how long, and who can see it. No accounts, cookies, ads or tracking scripts, and secrets we cannot read.',
    ['path' => '/privacy']
);
ot_jsonld();
ot_nav('privacy');
?>
  <main id="main">
    <section class="hero-band page-hero">
      <div class="wrap">
        <h1>Privacy</h1>
        <p class="lede">We can&rsquo;t read your secrets, and we keep as little else as we can. Here&rsquo;s all of it.</p>
      </div>
    </section>
    <div class="wrap docs-grid">
      <nav class="toc" aria-label="On this page">
        <a href="#short">The short version</a>
        <a href="#keep">What we keep</a>
        <a href="#ai">With an AI assistant</a>
        <a href="#share">Who else sees it</a>
        <a href="#choices">Your choices</a>
        <a href="#contact">Contact</a>
      </nav>
      <article class="prose">
        <h2 id="short">The short version</h2>
        <ul>
          <li>No accounts, and we never ask for your name or email.</li>
          <li>No cookies, ads or tracking scripts, and no requests to other companies on any page.</li>
          <li>Your secret is encrypted in your browser. We never receive the key or a passphrase.</li>
        </ul>

        <h2 id="keep">What we keep, and for how long</h2>
        <div class="table-wrap"><table>
          <thead><tr><th scope="col">What</th><th scope="col">Why</th><th scope="col">How long</th></tr></thead>
          <tbody>
            <tr><th scope="row">The scrambled secret</th><td>To deliver it once</td><td>Until it&rsquo;s opened or expires. An expired one can&rsquo;t be opened, and is cleared within about an hour</td></tr>
            <tr><th scope="row">Its details</th><td>When it was made and expires, whether it needs a passphrase, and a one-way fingerprint that checks the reader has the whole link</td><td>Deleted with the secret</td></tr>
            <tr><th scope="row">Counts of links made and opened, by network address</th><td>To stop abuse</td><td>A few hours</td></tr>
            <tr><th scope="row">Two running totals</th><td>How many links have been made and opened in all, with nothing about who. The home page shows one</td><td>Kept</td></tr>
            <tr><th scope="row">Web server logs</th><td>Network address, time, page and browser type, to keep the site running, stop abuse and count visits</td><td>About 4 weeks</td></tr>
            <tr><th scope="row">Error reports</th><td>To fix problems. They leave out your address and the link</td><td>No fixed limit</td></tr>
          </tbody>
        </table></div>
        <p>Server logs include the part of a link before the <code>#</code>, which can&rsquo;t open it. The server&rsquo;s security filter keeps its own short log of requests for about a week.</p>
        <p><strong>Backups.</strong> Our nightly database backup leaves out the scrambled secrets and the counts by network address. The whole server is also backed up every night in case it fails. A secret waiting to be opened at that moment is in that copy, still scrambled and without its key. So are the logs and the counts by network address. Those backups are kept for up to about six months. We don&rsquo;t use them to bring secrets back.</p>

        <h2 id="ai">With an AI assistant</h2>
        <p>The connector takes only the options for your page: how long the link lasts, and whether to make a password and how long. It has no field for a secret, and we don&rsquo;t record the options. Our server logs show the address the request came from, as they do for any visitor.</p>
        <p>What you type to an assistant is covered by that company&rsquo;s privacy policy, not ours. Don&rsquo;t put the secret in the chat.</p>

        <h2 id="share">Who else sees it</h2>
        <p>We don&rsquo;t sell or share what we keep. It sits on a server we run at a hosting company. If the law required us to hand something over, all we&rsquo;d have is what&rsquo;s in the table: at most a scrambled secret, without its key.</p>

        <h2 id="choices">Your choices</h2>
        <p>To take a secret back before it&rsquo;s read, open the link yourself. That deletes it. To ask about anything else we keep, or to have it removed, contact us.</p>

        <h2 id="contact">Contact</h2>
        <p>BurnSlip is made by Champlin Enterprises, LLC in Chicago, Illinois. <a href="https://champlinenterprises.com/contact" rel="noopener">Send us a message</a> with a question about privacy or anything else. <a href="/docs">How BurnSlip works</a> explains the encryption.</p>
        <p>Last updated December 26, 2026. If this page changes, we&rsquo;ll change the date.</p>
      </article>
    </div>
  </main>
<?php ot_footer(); ?>
</body>
</html>
