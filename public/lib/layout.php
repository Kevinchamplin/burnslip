<?php
declare(strict_types=1);

require_once __DIR__ . '/uses.php';

/** Shared chrome for every BurnSlip page. No inline styles/scripts (strict CSP). */

function ot_head(string $title, string $desc, array $opts = []): void
{
    // A secret's page never states its own address: the key after the # would be missing from it,
    // and an app that opened that address instead would show a broken link.
    $private   = !empty($opts['private']);
    $path      = $opts['path'] ?? '/';
    $canonical = OT_BASE_URL . $path;
    $robots    = $private || !empty($opts['noindex']) ? 'noindex, nofollow' : 'index, follow';
    $image     = OT_BASE_URL . '/assets/' . ($opts['image'] ?? 'brand/social.png');
    $imageAlt  = $opts['imageAlt']
        ?? 'BurnSlip. One link. One look. Gone.';
    $h = fn (string $s): string => htmlspecialchars($s, ENT_QUOTES, 'UTF-8');
    ?><!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= $h($title) ?></title>
  <meta name="description" content="<?= $h($desc) ?>">
  <meta name="robots" content="<?= $robots ?>">
<?php if (!$private): ?>
  <link rel="canonical" href="<?= $h($canonical) ?>">
  <meta property="og:url" content="<?= $h($canonical) ?>">
<?php endif; ?>
  <link rel="icon" href="/favicon.ico" sizes="32x32">
  <link rel="icon" href="/assets/brand/favicon.svg" type="image/svg+xml">
  <link rel="apple-touch-icon" href="/assets/brand/apple-touch-icon.png">
  <link rel="manifest" href="/site.webmanifest">
  <meta name="theme-color" content="#1B1013">

  <meta property="og:type" content="website">
  <meta property="og:site_name" content="BurnSlip">
  <meta property="og:locale" content="en_US">
  <meta property="og:title" content="<?= $h($title) ?>">
  <meta property="og:description" content="<?= $h($desc) ?>">
  <meta property="og:image" content="<?= $h($image) ?>">
  <meta property="og:image:secure_url" content="<?= $h($image) ?>">
  <meta property="og:image:type" content="image/png">
  <meta property="og:image:width" content="1200">
  <meta property="og:image:height" content="630">
  <meta property="og:image:alt" content="<?= $h($imageAlt) ?>">

  <meta name="twitter:card" content="summary_large_image">
  <meta name="twitter:title" content="<?= $h($title) ?>">
  <meta name="twitter:description" content="<?= $h($desc) ?>">
  <meta name="twitter:image" content="<?= $h($image) ?>">
  <meta name="twitter:image:alt" content="<?= $h($imageAlt) ?>">

  <link rel="stylesheet" href="/assets/app.css?v=<?= OT_VERSION ?>">
</head>
<body>
<?php }

/**
 * Emit JSON-LD (Organization + WebSite + SoftwareApplication, sitewide) plus any
 * page-specific nodes (e.g. a FAQPage on /docs). Output as a data block — not
 * executed JS, so the strict `script-src 'self'` CSP doesn't apply to it.
 */
function ot_jsonld(array $extra = []): void
{
    $org = [
        '@type'     => 'Organization',
        '@id'       => 'https://champlinenterprises.com/#organization',
        'name'      => 'Champlin Enterprises',
        'legalName' => 'Champlin Enterprises, LLC',
        'url'       => 'https://champlinenterprises.com',
        'logo'   => 'https://champlinenterprises.com/images/ce-monogram.png',
        'sameAs' => [
            'https://www.linkedin.com/company/champlin-enterprises-llc/',
            'https://github.com/Kevinchamplin',
            'https://www.facebook.com/champlinenterprises',
        ],
    ];

    $website = [
        '@type'      => 'WebSite',
        '@id'        => OT_BASE_URL . '/#website',
        'name'       => 'BurnSlip',
        'url'        => OT_BASE_URL . '/',
        'publisher'  => ['@id' => 'https://champlinenterprises.com/#organization'],
        'inLanguage' => 'en-US',
    ];

    $app = [
        '@type'               => ['SoftwareApplication', 'WebApplication'],
        '@id'                 => OT_BASE_URL . '/#app',
        'name'                => 'BurnSlip',
        'url'                 => OT_BASE_URL . '/',
        'applicationCategory' => 'SecurityApplication',
        'applicationSubCategory' => 'One-time secret & password sharing',
        'operatingSystem'     => 'Web browser (Chrome, Firefox, Safari, Edge)',
        'browserRequirements' => 'Requires JavaScript and the Web Crypto API',
        'description'         => 'BurnSlip is a free, zero-knowledge way to share a password, API key, '
            . 'or private note. Your secret is AES-256 encrypted in your browser and the link '
            . 'burns after a single view. The server only ever stores ciphertext it cannot read.',
        'isAccessibleForFree' => true,
        'offers'              => ['@type' => 'Offer', 'price' => '0', 'priceCurrency' => 'USD'],
        'featureList'         => [
            'Client-side AES-256-GCM encryption (zero-knowledge)',
            'One view: the secret is deleted as it is read',
            'Automatic expiry from 5 minutes to 7 days',
            'No account, no tracking, no third-party scripts',
            'Optional passphrase (PBKDF2) for a second factor',
            'Works with AI assistants through MCP, without showing them the secret',
        ],
        'brand'               => [
            '@type'  => 'Brand',
            'name'   => 'BurnSlip',
            'slogan' => 'One link. One look. Gone.',
            'logo'   => OT_BASE_URL . '/assets/brand/icon-512.png',
        ],
        'image'               => OT_BASE_URL . '/assets/brand/icon-512.png',
        'publisher'           => ['@id' => 'https://champlinenterprises.com/#organization'],
        'creator'             => ['@id' => 'https://champlinenterprises.com/#organization'],
        'inLanguage'          => 'en-US',
    ];

    $doc = [
        '@context' => 'https://schema.org',
        '@graph'   => array_merge([$org, $website, $app], $extra),
    ];

    echo '<script type="application/ld+json">'
        . json_encode($doc, JSON_HEX_TAG | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE)
        . "</script>\n";
}

/** Build a FAQPage node from [question => answer] pairs (plain-text answers). */
function ot_faq_node(array $qa, string $path = '/docs'): array
{
    $entities = [];
    foreach ($qa as $q => $a) {
        $entities[] = [
            '@type'          => 'Question',
            'name'           => $q,
            'acceptedAnswer' => ['@type' => 'Answer', 'text' => $a],
        ];
    }
    return [
        '@type'      => 'FAQPage',
        '@id'        => OT_BASE_URL . $path . '#faq',
        'mainEntity' => $entities,
    ];
}

/**
 * The official logo, straight from the brand kit (see brand/README.md). Never redraw it.
 * 'dark' is for the solid Char surfaces, 'light' for white or paper.
 */
function ot_logo(string $surface, int $height, string $alt = ''): string
{
    $width = (int) round($height * 3.93);
    return '<img class="logo" src="/assets/brand/burnslip-on-' . $surface . '.svg" width="' . $width
        . '" height="' . $height . '" alt="' . $alt . '">';
}

function ot_nav(string $active = ''): void
{
    $link = function (string $href, string $label, string $key, string $extra = '') use ($active): string {
        $cls = trim(($active === $key ? 'active ' : '') . $extra);
        return '<a href="' . $href . '"' . ($cls !== '' ? ' class="' . $cls . '"' : '')
            . ($active === $key ? ' aria-current="page"' : '') . '>' . $label . '</a>';
    };
    ?>
  <a class="skip" href="#main">Skip to content</a>
  <header class="site-header">
    <div class="wrap header-inner">
      <a class="brand" href="/" aria-label="BurnSlip home"><?= ot_logo('dark', 40) ?></a>
      <nav class="site-nav" aria-label="Primary">
        <?= $link('/docs', 'How it works', 'docs', 'nav-wide') ?>
        <?= $link('/safe', 'Is it safe?', 'safe') ?>
        <?= $link('/ai', 'Use with AI', 'ai') ?>
        <?= $link('/whats-new', "What's new", 'news', 'nav-optional') ?>
        <?= $link('/', 'Send a secret', 'home', 'nav-cta') ?>
      </nav>
    </div>
  </header>
<?php }

function ot_footer(): void
{
    ?>
  <footer class="site-footer">
    <div class="wrap footer-grid">
      <div>
        <a class="brand" href="/" aria-label="BurnSlip home"><?= ot_logo('dark', 44) ?></a>
        <p class="footer-tag">One link. One look. <em>Gone.</em></p>
      </div>
      <nav aria-label="Ways to use BurnSlip">
        <p class="footer-head">Use it for</p>
        <?php foreach (ot_uses() as $slug => $u): ?>
        <a href="/<?= $slug ?>"><?= htmlspecialchars($u['nav']) ?></a>
        <?php endforeach; ?>
      </nav>
      <nav aria-label="About BurnSlip">
        <p class="footer-head">BurnSlip</p>
        <a href="/safe">Is it safe?</a>
        <a href="/docs">How it works</a>
        <a href="/docs#limits">Honest limits</a>
        <a href="/privacy">Privacy</a>
        <a href="/terms">Terms</a>
        <a href="/ai">Use with AI</a>
        <a href="https://github.com/Kevinchamplin/burnslip" rel="noopener">Source code</a>
        <a href="/whats-new">What's new</a>
      </nav>
    </div>
    <div class="wrap footer-legal">
      <p>© <?= date('Y') ?> Champlin Enterprises, LLC. BurnSlip is made by <a href="https://champlinenterprises.com" rel="noopener">Champlin Enterprises</a>.</p>
    </div>
  </footer>
<?php }
