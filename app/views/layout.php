<?php
/** @var array $seo @var string $content @var string $page @var array $config */
if (!defined('HC_ROOT')) { http_response_code(404); exit; }

$ogType = $seo['og_type'] ?? 'website';
$schema = hc_schema($page, $seo);
$jsonLd = $schema === null ? '' : hc_json($schema);

// Size and type of the social preview, read from the file itself.
$ogFile = HC_ROOT . '/assets/img/' . basename((string) parse_url((string) $seo['og_image'], PHP_URL_PATH));
$ogInfo = @getimagesize($ogFile);

// The stylesheet is printed into the page (one request less before the first paint).
// 'inline_css' => false in app/config.php goes back to a linked file.
$inlineCss = ($config['inline_css'] ?? true) !== false;
// 'preload_fonts' => true in app/config.php asks the browser for the three font files
// before it has read the stylesheet. Off by default: text shows at once in the fallback
// font (font-display: swap), and an early font request competes with the main image.
// The address must be the very one the stylesheet uses, or the file is fetched twice:
// with the ?v= stamp when the styles are inline (hc_css_inline adds it), plain otherwise.
$preloadFonts = !empty($config['preload_fonts']);
$fontHref = function (string $file) use ($inlineCss): string {
    return $inlineCss ? hc_asset('fonts/' . $file) : '/assets/fonts/' . $file;
};
?>
<!DOCTYPE html>
<html lang="<?= hc_e($config['html_lang'] ?? 'sr-Latn') ?>">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= hc_e($seo['title']) ?></title>
  <meta name="description" content="<?= hc_e($seo['description']) ?>">
  <meta name="robots" content="<?= hc_e($seo['robots']) ?>">
<?php if (!empty($seo['canonical'])): ?>
  <link rel="canonical" href="<?= hc_e($seo['canonical']) ?>">
<?php endif; ?>
  <meta name="theme-color" content="#FBF8F3">
<?php foreach (hc_verify_tags() as $name => $token): ?>
  <meta name="<?= hc_e($name) ?>" content="<?= hc_e($token) ?>">
<?php endforeach; ?>

  <!-- Open Graph / Twitter -->
  <meta property="og:type" content="<?= hc_e($ogType) ?>">
  <meta property="og:site_name" content="<?= hc_e($config['name']) ?>">
  <meta property="og:locale" content="<?= hc_e($config['locale'] ?? 'sr_RS') ?>">
  <meta property="og:title" content="<?= hc_e($seo['title']) ?>">
  <meta property="og:description" content="<?= hc_e($seo['description']) ?>">
<?php if (!empty($seo['canonical'])): ?>
  <meta property="og:url" content="<?= hc_e($seo['canonical']) ?>">
<?php endif; ?>
  <meta property="og:image" content="<?= hc_e($seo['og_image']) ?>">
<?php if (is_array($ogInfo)): ?>
  <meta property="og:image:type" content="<?= hc_e($ogInfo['mime']) ?>">
  <meta property="og:image:width" content="<?= (int) $ogInfo[0] ?>">
  <meta property="og:image:height" content="<?= (int) $ogInfo[1] ?>">
<?php endif; ?>
  <meta property="og:image:alt" content="<?= hc_e($seo['og_image_alt']) ?>">
<?php if ($ogType === 'profile'): ?>
  <meta property="profile:first_name" content="Dragana">
  <meta property="profile:last_name" content="Kanjevac">
<?php endif; ?>
  <meta name="twitter:card" content="summary_large_image">
  <meta name="twitter:title" content="<?= hc_e($seo['title']) ?>">
  <meta name="twitter:description" content="<?= hc_e($seo['description']) ?>">
  <meta name="twitter:image" content="<?= hc_e($seo['og_image']) ?>">
  <meta name="twitter:image:alt" content="<?= hc_e($seo['og_image_alt']) ?>">

  <!-- Icons: ICO and PNG first (Google Search reads these), SVG last so that current browsers pick it -->
  <link rel="icon" href="/favicon.ico" sizes="48x48">
  <link rel="icon" href="<?= hc_e(hc_asset('img/icons/favicon-96.png')) ?>" type="image/png" sizes="96x96">
  <link rel="icon" href="<?= hc_e(hc_asset('img/icons/favicon.svg')) ?>" type="image/svg+xml">
  <link rel="apple-touch-icon" href="<?= hc_e(hc_asset('img/icons/apple-touch-icon.png')) ?>">
  <link rel="manifest" href="/site.webmanifest">

<?php if ($preloadFonts): foreach (['cormorant-garamond', 'cormorant-garamond-italic', 'dm-sans'] as $font): ?>
  <link rel="preload" href="<?= hc_e($fontHref($font . '.woff2')) ?>" as="font" type="font/woff2" crossorigin>
<?php endforeach; endif; ?>
<?php if ($inlineCss): ?>
  <style><?= hc_css_inline() ?></style>
<?php else: ?>
  <link rel="stylesheet" href="<?= hc_e(hc_asset('css/site.css')) ?>">
<?php endif; ?>
<?php if ($jsonLd !== ''): ?>

  <script type="application/ld+json"><?= $jsonLd ?></script>
<?php endif; ?>
</head>
<body>
  <a class="hc-skip" href="#sadrzaj">Preskoči na sadržaj</a>
  <?php require HC_ROOT . '/app/views/partials/nav.php'; ?>
  <?= $content ?>
  <?php require HC_ROOT . '/app/views/partials/footer.php'; ?>
  <script src="<?= hc_e(hc_asset('js/site.js')) ?>" defer nonce="<?= hc_e(hc_nonce()) ?>"></script>
</body>
</html>
