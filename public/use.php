<?php
declare(strict_types=1);
require __DIR__ . '/lib/bootstrap.php';
require __DIR__ . '/lib/layout.php';
ot_security_headers();

$slug = (string) ($_GET['p'] ?? '');
$uses = ot_uses();
if (!isset($uses[$slug])) {
    require __DIR__ . '/404.php';
    exit;
}
$u = $uses[$slug];
$h = fn (string $s): string => htmlspecialchars($s, ENT_QUOTES, 'UTF-8');

ot_head($u['title'], $u['desc'], ['path' => '/' . $slug]);
ot_jsonld([ot_faq_node($u['faq'], '/' . $slug)]);
ot_nav();
?>
  <main id="main">
    <section class="hero-band page-hero">
      <div class="wrap">
        <h1><?= $h($u['h1']) ?></h1>
        <p class="lede"><?= $h($u['lede']) ?></p>
        <a class="btn btn-primary btn-lg" href="/">Send a secret, free</a>
      </div>
    </section>
    <section class="wrap split-section">
      <div>
        <h2><?= $h($u['why_h']) ?></h2>
        <?php foreach ($u['why'] as $p): ?><p><?= $h($p) ?></p><?php endforeach; ?>
      </div>
      <div class="note-card">
        <h2><?= $h($u['how_h']) ?></h2>
        <ul><?php foreach ($u['how'] as $p): ?><li><?= $h($p) ?></li><?php endforeach; ?></ul>
      </div>
    </section>
    <section class="tint-band">
      <div class="wrap split-section">
        <h2>Quick answers</h2>
        <div class="faq"><?php foreach ($u['faq'] as $q => $a): ?>
          <details open><summary><?= $h($q) ?></summary><p><?= $h($a) ?></p></details><?php endforeach; ?>
          <p><a href="/docs">Read exactly how the encryption works</a></p>
        </div>
      </div>
    </section>
  </main>
<?php ot_footer(); ?>
</body>
</html>
