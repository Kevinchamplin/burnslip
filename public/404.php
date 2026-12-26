<?php
declare(strict_types=1);
require_once __DIR__ . '/lib/bootstrap.php';
require_once __DIR__ . '/lib/layout.php';
ot_security_headers();
http_response_code(404);
ot_head('Page not found | BurnSlip', 'That page does not exist.', ['path' => '/404', 'noindex' => true]);
ot_nav();
?>
  <main id="main" class="page-hero error-hero">
    <div class="wrap error-grid">
      <div>
      <h1>This page is not here.</h1>
      <p class="lede">If you were opening a secret, ask the sender to copy the whole link again. Otherwise, start fresh.</p>
      <a class="btn btn-primary btn-lg" href="/">Send a secret, free</a>
      </div>
      <img class="error-mark" src="/assets/brand/mark.svg" width="300" height="300" alt="">
    </div>
  </main>
<?php ot_footer(); ?>
</body>
</html>
