<?php
/**
 * HeartCore Studio - front controller.
 * Flight microframework handles routing, SEO and page rendering.
 * Lives at the project root; the project root is the document root.
 */

declare(strict_types=1);

// When running under PHP's built-in server, let it serve existing static files.
if (PHP_SAPI === 'cli-server') {
    $file = __DIR__ . parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
    if (is_file($file) && basename($file) !== 'index.php') {
        return false;
    }
}

// The hosting runs PHP in another time zone (its dates came out as -01:00).
date_default_timezone_set('Europe/Belgrade');

require __DIR__ . '/vendor/autoload.php';

define('HC_ROOT', __DIR__);
$config = require HC_ROOT . '/app/config.php';
$data   = require HC_ROOT . '/app/data.php';

// vendor/ is not part of a deploy, so files added after the first install are loaded
// here and not through composer's autoload.
require HC_ROOT . '/app/seo.php';
require_once HC_ROOT . '/app/contact.php';

// A form posts with POST. Do not let "?_method=POST" or an X-HTTP-Method-Override header
// turn a plain GET into one (Flight reads the method when the request object is built).
\flight\net\Request::$allowMethodOverride = false;
Flight::set('flight.allow_method_override', false);

Flight::set('hc.config', $config);
Flight::set('hc.data', $data);

hc_contact_store();       // moves an old, publicly readable storage/contact-messages.log out of reach
hc_normalize_request();   // one origin and one URL per page; may answer with a redirect and exit

/* ── Rendering ───────────────────────────────────────────────
   Tiny output-buffer renderer: render a page view into $content, then wrap it
   in the layout. Keeps full control over <head> SEO without view-engine quirks. */
function hc_view(string $name, array $vars = []): string
{
    extract($vars, EXTR_SKIP);
    $config = Flight::get('hc.config');
    $data   = Flight::get('hc.data');
    ob_start();
    require HC_ROOT . '/app/views/' . $name . '.php';
    return ob_get_clean();
}

/**
 * Render a full page.
 * @param string $view   view file under app/views (without .php)
 * @param string $page   page key (drives nav active state, title, description, structured data)
 * @param array  $seo    title/description/og overrides
 * @param array  $vars   extra view variables
 */
function hc_render(string $view, string $page, array $seo = [], array $vars = []): void
{
    $config = Flight::get('hc.config');
    $origin = hc_origin();

    // The canonical URL comes from the route map, never from the requested URL, so a query
    // string, upper case, a trailing slash or /index.php cannot leak into it. The 404 page
    // (page key '') has no canonical at all.
    $routes    = hc_public_routes();
    $canonical = isset($routes[$page]) ? $origin . $routes[$page] : null;
    $social    = hc_social_image($page);

    $seo = array_merge([
        'title'        => $config['name'],
        'description'  => $config['description'],
        'canonical'    => $canonical,
        'og_type'      => $page === 'dragana' ? 'profile' : 'website',
        // with the ?v= stamp: /assets/ is cached for a year, so a replaced picture needs a new address
        'og_image'     => $origin . hc_asset('img/' . $social[0]),
        'og_image_alt' => $social[1],
        'robots'       => 'index, follow, max-image-preview:large',
    ], hc_meta($page), $seo);

    hc_html_headers();
    $content = hc_view($view, array_merge($vars, ['page' => $page]));
    echo hc_view('layout', [
        'seo'     => $seo,
        'content' => $content,
        'page'    => $page,
    ]);
}

/* ── Routes ──────────────────────────────────────────────── */

Flight::route('GET /', function () {
    hc_render('home', 'home');
});

Flight::route('GET /studio/@key', function (string $key) {
    $data = Flight::get('hc.data');
    if (!isset($data['studios'][$key]) || !hc_studio_visible($key)) {
        Flight::notFound();
        return;
    }
    $s = $data['studios'][$key];
    // A studio without its own entry in hc_meta() (Studio II, once it is shown) gets a plain
    // title and the start of its lead text, cut at a word.
    hc_render('studio', $key, hc_meta($key) ? [] : [
        'title'       => $s['name'] . ' - ' . $s['place'] . ' | HeartCore Studio',
        'description' => hc_excerpt($s['lead']),
    ], ['studio' => $s]);
});

Flight::route('GET /o-pilates-metodi', function () {
    hc_render('metoda', 'metoda');
});

Flight::route('GET /o-nama', function () {
    hc_render('about', 'about');
});

Flight::route('GET /dragana-kanjevac', function () {
    hc_render('dragana', 'dragana');
});

Flight::route('GET /usluge', function () {
    hc_render('usluge', 'usluge');
});

Flight::route('GET /edukacija/@slug', function (string $slug) {
    $map = ['klasicni-pilates' => 'edu-klasicni', 'savremeni-pilates' => 'edu-savremeni'];
    $data = Flight::get('hc.data');
    if (!isset($map[$slug])) {
        Flight::notFound();
        return;
    }
    $key = $map[$slug];
    hc_render('edukacija', $key, [], ['edu' => $data['education'][$key]]);
});

Flight::route('GET /kontakt', function () {
    hc_render('kontakt', 'kontakt', [], ['form' => ['values' => [], 'errors' => [], 'sent' => false]]);
});

Flight::route('POST /kontakt', function () {
    hc_handle_contact();
});

/* The two section paths have no page of their own. Send them to the first page of the
   section instead of a 404 (temporary redirect: a real overview page may come later).
   The target is a path, so the visitor stays on the host they came to (a local or
   preview copy is not sent to the live site). */
Flight::route('GET /studio', function () {
    Flight::redirect(hc_url('vozdovac'), 302);
});
Flight::route('GET /edukacija', function () {
    Flight::redirect(hc_url('edu-klasicni'), 302);
});

/* SEO helpers: all of them print the canonical origin from config base_url. */
Flight::route('GET /robots.txt', function () {
    Flight::response()->header('Content-Type', 'text/plain; charset=utf-8');
    echo hc_robots_txt();
});

Flight::route('GET /sitemap.xml', function () {
    Flight::response()->header('Content-Type', 'application/xml; charset=utf-8');
    Flight::response()->header('X-Robots-Tag', 'noindex');
    echo hc_sitemap_xml();
});

Flight::route('GET /llms.txt', function () {
    Flight::response()->header('Content-Type', 'text/plain; charset=utf-8');
    Flight::response()->header('X-Robots-Tag', 'noindex');
    echo hc_llms_txt();
});

Flight::route('GET /site.webmanifest', function () {
    Flight::response()->header('Content-Type', 'application/manifest+json; charset=utf-8');
    Flight::response()->header('Cache-Control', 'public, max-age=86400');
    echo hc_manifest_json();
});

/* Icons. A deploy carries only index.php, app/ and assets/, so the root URLs that browsers
   and crawlers ask for on their own are answered from /assets/img/icons. */
function hc_send_file(string $file, string $type): void
{
    if (!is_file($file)) {
        Flight::notFound();
        return;
    }
    Flight::response()->header('Content-Type', $type);
    Flight::response()->header('Cache-Control', 'public, max-age=604800');
    readfile($file);
}
Flight::route('GET /favicon.ico', function () {
    hc_send_file(HC_ROOT . '/assets/img/icons/favicon.ico', 'image/x-icon');
});
Flight::route('GET /apple-touch-icon.png', function () {
    hc_send_file(HC_ROOT . '/assets/img/icons/apple-touch-icon.png', 'image/png');
});
Flight::route('GET /apple-touch-icon-precomposed.png', function () {
    hc_send_file(HC_ROOT . '/assets/img/icons/apple-touch-icon.png', 'image/png');
});

/* 404 */
Flight::map('notFound', function () {
    if (!headers_sent()) {
        http_response_code(404);
    }
    hc_render('notfound', '', [
        'title'  => 'Stranica nije pronađena | HeartCore',
        'robots' => 'noindex, follow',
    ]);
    exit;
});

Flight::start();
