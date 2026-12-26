<?php
/**
 * HeartCore - SEO plumbing. Loaded explicitly by index.php: vendor/ is not part of
 * a deploy, so nothing here may depend on composer's "files" autoload, and
 * app/config.php is not part of a deploy either, so nothing here needs new config keys.
 *
 *   hc_normalize_request()  one origin and one URL per page (301)
 *   hc_meta()               title and description per page
 *   hc_schema()             structured data (@graph) per page
 *   hc_sitemap_xml(), hc_robots_txt(), hc_llms_txt(), hc_manifest_json()
 *   hc_html_headers()       response headers for HTML pages
 */

if (!defined('HC_ROOT')) { http_response_code(404); exit; }

if (!function_exists('hc_origin')) {

    /** True when the visitor reached us over HTTPS, also when TLS ends at a proxy or CDN in
     *  front of PHP. Every hint counts as "yes": a wrong "no" could start a redirect loop,
     *  a wrong "yes" only skips one redirect. */
    function hc_is_https(): bool
    {
        $s = $_SERVER;
        $https = strtolower((string) ($s['HTTPS'] ?? ''));
        if ($https !== '' && $https !== 'off') return true;
        if ((string) ($s['SERVER_PORT'] ?? '') === '443') return true;
        if (strtolower((string) ($s['REQUEST_SCHEME'] ?? '')) === 'https') return true;
        // "https", or a list such as "https, http" where the first entry is the visitor's side
        $proto = strtolower(trim(explode(',', (string) ($s['HTTP_X_FORWARDED_PROTO'] ?? ''))[0]));
        if ($proto === 'https') return true;
        if (strtolower((string) ($s['HTTP_X_FORWARDED_SSL'] ?? '')) === 'on') return true;
        if (strtolower((string) ($s['HTTP_FRONT_END_HTTPS'] ?? '')) === 'on') return true;
        return strpos((string) ($s['HTTP_CF_VISITOR'] ?? ''), '"https"') !== false;
    }

    /** Canonical origin without a trailing slash, e.g. https://draganakanjevac.rs.
     *  Taken from config base_url; without it, from the request. */
    function hc_origin(): string
    {
        $config = Flight::get('hc.config');
        $base = rtrim((string) ($config['base_url'] ?? ''), '/');
        if ($base !== '') return $base;
        return (hc_is_https() ? 'https' : 'http') . '://' . ($_SERVER['HTTP_HOST'] ?? 'localhost');
    }

    /** True when the request host is the canonical host (ports ignored). */
    function hc_on_canonical_host(): bool
    {
        $canon = strtolower((string) parse_url(hc_origin(), PHP_URL_HOST));
        $host  = strtolower((string) preg_replace('/:\d+$/', '', (string) ($_SERVER['HTTP_HOST'] ?? '')));
        return $canon !== '' && $host === $canon;
    }

    /** Page key => path for every page that is public right now (a studio hidden in
     *  app/data.php is left out). */
    function hc_public_routes(): array
    {
        $studios = Flight::get('hc.data')['studios'] ?? [];
        $out = [];
        foreach (hc_routes() as $key => $path) {
            if (isset($studios[$key]) && !hc_studio_visible($key)) continue;
            $out[$key] = $path;
        }
        return $out;
    }

    /**
     * One URL per page. Runs before routing and answers with a redirect when the
     * request is not in canonical form:
     *   - http or www. on the production host     -> https://<canonical host>
     *   - trailing slash, doubled slashes, /index.php, upper case, when the tidy path
     *     is a page that exists (anything else is left alone, so a redirect never
     *     lands on a 404)
     * The origin part acts only when the request host is the canonical host or its
     * "www." twin, so localhost, 127.0.0.1 and preview hosts are never sent elsewhere.
     * Query strings are kept (campaign parameters survive); the canonical tag is what
     * drops them. Paths are tidied for GET and HEAD only, a POST is never rewritten.
     * Switch: 'canonical_redirects' => false in app/config.php turns all of it off
     * on the server without a deploy (for example if a proxy is ever put in front
     * of the site and HTTPS can no longer be detected).
     */
    function hc_normalize_request(): void
    {
        if (PHP_SAPI === 'cli') return;
        $config = Flight::get('hc.config');
        if (($config['canonical_redirects'] ?? true) === false) return;

        $method = strtoupper((string) ($_SERVER['REQUEST_METHOD'] ?? 'GET'));
        $read   = ($method === 'GET' || $method === 'HEAD');
        $uri    = (string) ($_SERVER['REQUEST_URI'] ?? '/');
        $q      = strpos($uri, '?');
        $path   = $q === false ? $uri : substr($uri, 0, $q);
        $query  = $q === false ? '' : substr($uri, $q);
        if ($path === '' || $path[0] !== '/') return; // absolute-form request line: leave it alone

        $clean = $path;
        if ($read) {
            $try = (string) preg_replace('#/{2,}#', '/', $path);
            $try = (string) preg_replace('#^/index\.php(?=/|$)#i', '', $try);
            $try = strtolower(rtrim($try, '/'));
            if ($try === '') $try = '/';
            $known = array_merge(array_values(hc_public_routes()),
                ['/robots.txt', '/sitemap.xml', '/llms.txt', '/favicon.ico', '/site.webmanifest']);
            if (in_array($try, $known, true)) $clean = $try;
        }

        $target = null;
        $base   = rtrim((string) ($config['base_url'] ?? ''), '/');
        $parts  = $base !== '' ? parse_url($base) : false;
        if (is_array($parts) && !empty($parts['host'])) {
            $canonHost  = strtolower($parts['host']);
            $canonHttps = strtolower((string) ($parts['scheme'] ?? 'https')) === 'https';
            $host  = strtolower((string) preg_replace('/:\d+$/', '', (string) ($_SERVER['HTTP_HOST'] ?? '')));
            $bare  = function (string $h): string { return strpos($h, 'www.') === 0 ? substr($h, 4) : $h; };
            if ($host !== '' && $bare($host) === $bare($canonHost)
                && ($host !== $canonHost || ($canonHttps && !hc_is_https()))) {
                $target = $base . $clean . $query;
            }
        }
        if ($target === null && $clean !== $path) {
            $target = $clean . $query;      // $clean is one of the known paths here
        }
        if ($target === null) return;

        // 301 for reads; 308 keeps method and body should a form ever post to the wrong origin.
        // One hour of browser caching instead of "forever": a wrong redirect can be taken back.
        if ($read) header('Cache-Control: public, max-age=3600');
        header('Location: ' . $target, true, $read ? 301 : 308);
        exit;
    }

    /**
     * Title and meta description per page key. Titles stay under about 60 characters
     * and descriptions under about 155, so search results show them whole. Each page
     * leads with the phrase people search for (checked against Google's suggestions
     * for Serbia, Dec 2026) and names the studio last.
     */
    function hc_meta(string $page): array
    {
        static $meta = null;
        if ($meta === null) {
            $phone = (string) (Flight::get('hc.config')['contact']['phone_display'] ?? '');
            $meta = [
                'home' => [
                    'title'       => 'Pilates studio Beograd: reformer i klasični pilates | HeartCore',
                    'description' => 'HeartCore je pilates studio u Beogradu, na Voždovcu: klasični i savremeni pilates na reformeru i svim aparatusima, individualno i u grupama do 4 osobe.',
                ],
                'vozdovac' => [
                    'title'       => 'Reformer pilates Voždovac, Vojvode Stepe 259 | HeartCore',
                    'description' => 'Pilates studio HeartCore nalazi se na Voždovcu, u ulici Vojvode Stepe 259. Vežbate na Balanced Body reformerima i klasičnoj opremi, uz pogled na ceo grad.',
                ],
                'metoda' => [
                    'title'       => 'Pilates metoda: šest principa i Jozef Pilates | HeartCore',
                    'description' => 'Saznajte šta je pilates metoda: šest principa, priča o Jozefu Pilatesu, razlika između klasičnog i savremenog pilatesa i aparatusi na kojima se vežba.',
                ],
                'about' => [
                    'title'       => 'O nama: misija, vizija i pilates instruktori | HeartCore',
                    'description' => 'Upoznajte HeartCore, pilates studio u Beogradu posvećen autentičnoj pilates metodi: našu misiju i viziju, vlasnicu Draganu Kanjevac i tim instruktorki.',
                ],
                'dragana' => [
                    'title'       => 'Dragana Kanjevac, učitelj klasičnog pilatesa | HeartCore',
                    'description' => 'Dragana Kanjevac je prvi učitelj klasičnog pilatesa u Srbiji i osnivač studija HeartCore. Pročitajte njenu biografiju, liniju učitelja i spisak edukacija.',
                ],
                'usluge' => [
                    'title'       => 'Pilates cene Beograd: reformer i individualno | HeartCore',
                    'description' => "Pilates cene u studiju HeartCore u Beogradu: reformer u grupama do 4 osobe, individualni i duo časovi, Joe's Gym i specijalizovani programi.",
                ],
                'edu-klasicni' => [
                    'title'       => 'Edukacija za učitelje klasičnog pilatesa | HeartCore Beograd',
                    'description' => 'Edukacija za učitelje klasičnog pilatesa u studiju HeartCore: originalne vežbe, redosled i metodologija Jozefa Pilatesa. Zakažite online konsultaciju.',
                ],
                'edu-savremeni' => [
                    'title'       => 'Obuka za pilates instruktore: Reformer i Mat | HeartCore',
                    'description' => 'Edukacija za pilates instruktore u Beogradu: kurs za Reformer (online i uživo, 3 seminara) i Mat (2 seminara uživo), uz priručnik i praksu sa polaznicima.',
                ],
                'kontakt' => [
                    'title'       => 'Kontakt: zakažite čas pilatesa | HeartCore Studio Beograd',
                    'description' => 'Zakažite prvi čas pilatesa u studiju HeartCore: Vojvode Stepe 259, Voždovac, Beograd.'
                                   . ($phone !== '' ? ' Pozovite ' . $phone . ' ili nam pošaljite poruku preko forme.' : ' Pošaljite nam poruku preko forme.'),
                ],
            ];
        }
        return $meta[$page] ?? [];
    }

    /** Short link label per page key (breadcrumbs in the structured data, llms.txt). */
    function hc_page_label(string $page): string
    {
        $labels = [
            'home' => 'Početna', 'vozdovac' => 'Studio Voždovac', 'dedinje' => 'HeartCore Classical',
            'metoda' => 'O Pilates metodi', 'about' => 'O nama', 'dragana' => 'Dragana Kanjevac',
            'usluge' => 'Usluge i cenovnik', 'edu-klasicni' => 'Edukacija: klasični pilates',
            'edu-savremeni' => 'Edukacija: savremeni pilates', 'kontakt' => 'Kontakt',
        ];
        return $labels[$page] ?? '';
    }

    /** Social preview per page: [file in /assets/img, alt text]. A page's own 1200 x 630
     *  JPEG is used when the file exists (tools/build_media.py, OG), otherwise og.jpg. */
    function hc_social_image(string $page): array
    {
        $own = [
            'vozdovac'      => ['og-studio.jpg',        'Pilates studio HeartCore na Voždovcu: reformeri i klasična pilates oprema'],
            'dragana'       => ['og-dragana.jpg',       'Dragana Kanjevac, učitelj klasičnog pilatesa i vlasnica studija HeartCore'],
            'edu-klasicni'  => ['og-edu-klasicni.jpg',  'Edukacija za učitelje klasičnog pilatesa u studiju HeartCore'],
            'edu-savremeni' => ['og-edu-savremeni.jpg', 'Edukacija za instruktore savremenog pilatesa u studiju HeartCore'],
        ];
        if (isset($own[$page]) && is_file(HC_ROOT . '/assets/img/' . $own[$page][0])) return $own[$page];
        return ['og.jpg', 'Čas pilatesa u studiju HeartCore u Beogradu: instruktorka i vežbačica na reformeru'];
    }

    /** When a page last changed: the newest of its view file, the content file and, for
     *  the two pages that print phone and opening hours, the config file. 0 when unknown.
     *  Never in the future (an upload can shift file times by the time zone offset). */
    function hc_page_lastmod(string $page): int
    {
        $views = [
            'home' => 'home', 'vozdovac' => 'studio', 'dedinje' => 'studio', 'metoda' => 'metoda',
            'about' => 'about', 'dragana' => 'dragana', 'usluge' => 'usluge',
            'edu-klasicni' => 'edukacija', 'edu-savremeni' => 'edukacija', 'kontakt' => 'kontakt',
        ];
        if (!isset($views[$page])) return 0;
        $files = [HC_ROOT . '/app/data.php', HC_ROOT . '/app/views/' . $views[$page] . '.php'];
        if ($page === 'vozdovac' || $page === 'kontakt') $files[] = HC_ROOT . '/app/config.php';
        $t = 0;
        foreach ($files as $f) $t = max($t, (int) @filemtime($f));
        return min($t, time());
    }

    /** '4.800 RSD' => 4800; anything without a plain amount ('Na upit') => 0. */
    function hc_price_amount(string $text): int
    {
        if (!preg_match('/^(\d{1,3}(?:\.\d{3})+|\d+)\s*RSD$/u', trim($text), $m)) return 0;
        return (int) str_replace('.', '', $m[1]);
    }

    /** Lowest and highest listed price as one short string, e.g. "4.500 - 43.000 RSD". */
    function hc_price_range(): string
    {
        $nums = [];
        foreach (Flight::get('hc.data')['pricing'] ?? [] as $row) {
            foreach ($row['options'] as $opt) {
                $n = hc_price_amount((string) $opt[1]);
                if ($n > 0) $nums[] = $n;
            }
        }
        if (!$nums) return '';
        $fmt = function (int $n): string { return number_format($n, 0, ',', '.'); };
        return $fmt(min($nums)) . ' - ' . $fmt(max($nums)) . ' RSD';
    }

    /**
     * Opening hours for the structured data, read from the rows the pages print
     * (config contact.hours), for example ['Ponedeljak - Petak', '08:00 - 22:00'] and
     * ['Subota i Nedelja', '09:00 - 15:00']. One source: when the hours are changed in
     * app/config.php on the server, the markup follows. If any row cannot be read,
     * nothing is returned, because no hours is better than wrong hours.
     */
    function hc_schema_hours(array $rows): array
    {
        $days = [
            'ponedeljak' => 'Monday', 'utorak' => 'Tuesday', 'sreda' => 'Wednesday',
            'četvrtak' => 'Thursday', 'cetvrtak' => 'Thursday', 'petak' => 'Friday',
            'subota' => 'Saturday', 'nedelja' => 'Sunday',
        ];
        $week = array_values(array_unique(array_values($days)));
        $dash = '[-\x{2013}\x{2014}]';
        $out  = [];
        foreach ($rows as $row) {
            $label = mb_strtolower(trim((string) ($row[0] ?? '')), 'UTF-8');
            $time  = trim((string) ($row[1] ?? ''));
            if (!preg_match('/^(\d{1,2}):(\d{2})\s*' . $dash . '\s*(\d{1,2}):(\d{2})$/u', $time, $t)) return [];
            $set = [];
            if (preg_match('/^(\S+)\s*' . $dash . '\s*(\S+)$/u', $label, $m)) {
                if (!isset($days[$m[1]], $days[$m[2]])) return [];
                $a = (int) array_search($days[$m[1]], $week, true);
                $b = (int) array_search($days[$m[2]], $week, true);
                if ($a > $b) return [];
                $set = array_slice($week, $a, $b - $a + 1);
            } else {
                foreach (preg_split('/\s*,\s*|\s+i\s+/u', $label) as $d) {
                    if (!isset($days[$d])) return [];
                    $set[] = $days[$d];
                }
            }
            $out[] = [
                '@type'     => 'OpeningHoursSpecification',
                'dayOfWeek' => $set,
                'opens'     => sprintf('%02d:%02d', $t[1], $t[2]),
                'closes'    => sprintf('%02d:%02d', $t[3], $t[4]),
            ];
        }
        return $out;
    }

    /**
     * Structured data for one page: the studio, the site, the page with its
     * breadcrumb, and on the pages that carry them the owner and the price list.
     * Every value comes from app/config.php and app/data.php; nothing is invented.
     * Returns null where there is nothing to describe (the 404 page).
     */
    function hc_schema(string $page, array $seo): ?array
    {
        $routes = hc_public_routes();
        if (!isset($routes[$page])) return null;

        $config = Flight::get('hc.config');
        $data   = Flight::get('hc.data');
        $biz    = $data['business'] ?? [];
        $c      = $config['contact'];
        $o      = hc_origin();
        $url    = $o . $routes[$page];
        $lang   = 'sr-Latn';
        // with the ?v= stamp, like every other link into /assets/ (cached for a year)
        $img    = function (string $file) use ($o): ?string {
            return is_file(HC_ROOT . '/assets/img/' . $file) ? $o . hc_asset('img/' . $file) : null;
        };

        $studioId  = $o . '/#studio';
        $siteId    = $o . '/#website';
        $personId  = $o . hc_url('dragana') . '#person';
        $pageId    = $url . '#webpage';
        $catalogId = $o . hc_url('usluge') . '#cenovnik';

        $sameAs = [];
        foreach ($biz['social'] ?? [] as $s) $sameAs[] = $s['url'];
        foreach ($biz['same_as'] ?? [] as $u) $sameAs[] = $u;

        $studio = [
            '@type'         => $biz['schema_type'] ?? 'HealthClub',
            '@id'           => $studioId,
            'name'          => $config['name'],
            'alternateName' => 'HeartCore',
            'description'   => $config['description'],
            'url'           => $o . '/',
            'telephone'     => $c['phone_href'],
            'email'         => $c['email'],
        ];
        if ($logo = $img('icons/icon-512.png')) $studio['logo'] = $logo;
        $images = array_values(array_filter([$img('og.jpg'), $img('vozdovac-card.webp'), $img('vozdovac-hero.webp')]));
        if ($images) $studio['image'] = $images;
        $studio += [
            'address' => [
                '@type'           => 'PostalAddress',
                'streetAddress'   => $biz['street'] ?? 'Vojvode Stepe 259',
                'addressLocality' => $biz['city'] ?? 'Beograd',
                'postalCode'      => $biz['postal'] ?? '11000',
                'addressCountry'  => $biz['country'] ?? 'RS',
            ],
            'areaServed' => ['@type' => 'City', 'name' => 'Beograd'],
            'founder'    => ['@id' => $personId],
            'currenciesAccepted' => 'RSD',
        ];
        if (!empty($biz['geo'])) {
            $studio['geo'] = ['@type' => 'GeoCoordinates', 'latitude' => (float) $biz['geo']['lat'], 'longitude' => (float) $biz['geo']['lng']];
        }
        if (!empty($biz['map_url'])) $studio['hasMap'] = $biz['map_url'];
        if (!empty($biz['founded'])) $studio['foundingDate'] = (string) $biz['founded'];
        if (($range = hc_price_range()) !== '') $studio['priceRange'] = $range;

        // Hours: the rows the pages print (config); business.hours in data.php only as a fallback.
        $hours = hc_schema_hours($c['hours'] ?? []);
        if (!$hours) {
            foreach ($biz['hours'] ?? [] as $h) {
                $hours[] = ['@type' => 'OpeningHoursSpecification', 'dayOfWeek' => $h[0], 'opens' => $h[1], 'closes' => $h[2]];
            }
        }
        if ($hours) $studio['openingHoursSpecification'] = $hours;
        if ($sameAs) $studio['sameAs'] = array_values(array_unique($sameAs));
        if ($page === 'usluge') $studio['hasOfferCatalog'] = ['@id' => $catalogId];

        $host = strtolower((string) parse_url($o, PHP_URL_HOST));
        $site = [
            '@type'         => 'WebSite',
            '@id'           => $siteId,
            'url'           => $o . '/',
            'name'          => $config['name'],
            'alternateName' => array_values(array_filter(['HeartCore', $host])),
            'inLanguage'    => $lang,
            'publisher'     => ['@id' => $studioId],
        ];

        $types = ['about' => 'AboutPage', 'kontakt' => 'ContactPage', 'dragana' => 'ProfilePage'];
        $webPage = [
            '@type'        => $types[$page] ?? 'WebPage',
            '@id'          => $pageId,
            'url'          => $url,
            'name'         => $seo['title'] ?? $config['name'],
            'description'  => $seo['description'] ?? $config['description'],
            'inLanguage'   => $lang,
            'isPartOf'     => ['@id' => $siteId],
            'about'        => ['@id' => $studioId],
        ];
        if (($mod = hc_page_lastmod($page)) > 0) $webPage['dateModified'] = date('c', $mod);

        // The main photo that is really on the page (/usluge, /kontakt and the method page have none).
        $photos = [
            'home' => 'poster-hero.webp', 'vozdovac' => 'vozdovac-hero.webp', 'about' => 'about-mission.webp',
            'dragana' => 'dragana.webp', 'edu-klasicni' => 'edu-klasicni.webp', 'edu-savremeni' => 'edu-savremeni.webp',
        ];
        $photo = isset($photos[$page]) ? $img($photos[$page]) : null;
        if ($photo !== null) {
            $node = ['@type' => 'ImageObject', '@id' => $url . '#primaryimage', 'url' => $photo];
            $size = @getimagesize(HC_ROOT . '/assets/img/' . $photos[$page]);
            if (is_array($size)) {
                $node['width']  = (int) $size[0];
                $node['height'] = (int) $size[1];
            }
            $webPage['primaryImageOfPage'] = $node;
        }

        $graph = [$studio, $site];

        // The owner: in full on her page, as a reference node elsewhere.
        $person = ['@type' => 'Person', '@id' => $personId, 'name' => 'Dragana Kanjevac', 'url' => $o . hc_url('dragana')];
        if ($page === 'dragana') {
            $d = $data['dragana'];
            $person += [
                'givenName'   => 'Dragana',
                'familyName'  => 'Kanjevac',
                'jobTitle'    => 'Učitelj klasičnog pilatesa, osnivač studija HeartCore',
                'description' => $d['bio'][0],
                'worksFor'    => ['@id' => $studioId],
                'knowsAbout'  => ['Klasični pilates', 'Savremeni pilates', 'Pilates Reformer', 'Pilates Mat'],
            ];
            if ($photo !== null) $person['image'] = $photo;
            // Her own public profiles only (business.person_same_as); the studio's profiles belong to the studio node.
            if (!empty($biz['person_same_as'])) $person['sameAs'] = array_values($biz['person_same_as']);
            $webPage['mainEntity'] = ['@id' => $personId];
        }
        $graph[] = $person;

        if ($page === 'usluge') {
            $offers = [];
            foreach ($data['pricing'] as $row) {
                foreach ($row['options'] as $opt) {
                    $amount = hc_price_amount((string) $opt[1]);
                    if ($amount <= 0) continue; // "Na upit": no price to state
                    $offers[] = [
                        '@type'         => 'Offer',
                        'name'          => $row['name'] . ($opt[0] !== '' ? ', ' . $opt[0] : ''),
                        'price'         => (string) $amount,
                        'priceCurrency' => 'RSD',
                        'itemOffered'   => ['@type' => 'Service', 'name' => $row['name'], 'description' => $row['desc'], 'provider' => ['@id' => $studioId]],
                    ];
                }
            }
            $graph[] = ['@type' => 'OfferCatalog', '@id' => $catalogId, 'name' => 'Usluge i cenovnik', 'itemListElement' => $offers];
            $webPage['mainEntity'] = ['@id' => $catalogId];
        }

        if ($page !== 'home') {
            $trail = [['home', 'Početna']];
            if ($page === 'dragana') $trail[] = ['about', hc_page_label('about')];
            $trail[] = [$page, hc_page_label($page)];
            $items = [];
            foreach ($trail as $i => $t) {
                $items[] = ['@type' => 'ListItem', 'position' => $i + 1, 'name' => $t[1], 'item' => $o . hc_url($t[0])];
            }
            $crumbId = $url . '#breadcrumb';
            $graph[] = ['@type' => 'BreadcrumbList', '@id' => $crumbId, 'itemListElement' => $items];
            $webPage['breadcrumb'] = ['@id' => $crumbId];
        }

        $graph[] = $webPage;
        return ['@context' => 'https://schema.org', '@graph' => $graph];
    }

    /** JSON for a script tag: "<" and ">" are escaped, so the data cannot close the tag.
     *  '' when the value cannot be encoded (the caller then prints no script tag at all). */
    function hc_json(array $value): string
    {
        $json = json_encode($value, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_INVALID_UTF8_SUBSTITUTE);
        return $json === false ? '' : $json;
    }

    /**
     * Site ownership tags for the search engines' webmaster tools, as meta name => token.
     * Read from 'verify' in app/config.php (edited on the server) or, failing that, from
     * business.verify in app/data.php. Example: 'google-site-verification' => 'abc123'.
     */
    function hc_verify_tags(): array
    {
        $config = Flight::get('hc.config');
        $tags = $config['verify'] ?? (Flight::get('hc.data')['business']['verify'] ?? []);
        $out = [];
        foreach ((array) $tags as $name => $token) {
            if (is_string($name) && is_string($token) && $token !== '' && preg_match('/^[a-z0-9.\-]+$/i', $name)) {
                $out[$name] = $token;
            }
        }
        return $out;
    }

    function hc_robots_txt(): string
    {
        return "User-agent: *\nAllow: /\n\nSitemap: " . hc_origin() . "/sitemap.xml\n";
    }

    function hc_sitemap_xml(): string
    {
        $o = hc_origin();
        $xml = '<?xml version="1.0" encoding="UTF-8"?>' . "\n"
             . '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . "\n";
        foreach (hc_public_routes() as $key => $path) {
            $mod = hc_page_lastmod($key);
            $xml .= '  <url><loc>' . htmlspecialchars($o . $path, ENT_XML1 | ENT_QUOTES, 'UTF-8') . '</loc>'
                  . ($mod > 0 ? '<lastmod>' . date('Y-m-d', $mod) . '</lastmod>' : '') . '</url>' . "\n";
        }
        return $xml . "</urlset>\n";
    }

    /** llms.txt (llmstxt.org): a Markdown summary of the site for AI assistants. */
    function hc_llms_txt(): string
    {
        $config = Flight::get('hc.config');
        $data   = Flight::get('hc.data');
        $biz    = $data['business'] ?? [];
        $c      = $config['contact'];
        $o      = hc_origin();
        // The owner in the site's own words: the first sentence of her biography.
        $bio    = (string) ($data['dragana']['bio'][0] ?? '');
        $dot    = strpos($bio, '. ');
        $owner  = $dot === false ? $bio : substr($bio, 0, $dot + 1);

        $out  = '# ' . $config['name'] . "\n\n";
        $out .= '> ' . $config['description'] . "\n\n";
        $out .= 'Sajt je na srpskom jeziku (latinica). Studio se nalazi na adresi '
              . ($biz['street'] ?? 'Vojvode Stepe 259') . ', ' . ($biz['city'] ?? 'Beograd')
              . ' (Voždovac).' . ($owner !== '' ? ' ' . $owner : '') . "\n\n";
        $out .= "## Stranice\n\n";
        foreach (hc_public_routes() as $key => $path) {
            $m = hc_meta($key);
            $out .= '- [' . hc_page_label($key) . '](' . $o . $path . ')'
                  . (!empty($m['description']) ? ': ' . $m['description'] : '') . "\n";
        }
        $out .= "\n## Kontakt\n\n";
        $out .= '- Adresa: ' . ($biz['street'] ?? 'Vojvode Stepe 259') . ', ' . ($biz['postal'] ?? '11000') . ' ' . ($biz['city'] ?? 'Beograd') . "\n";
        $out .= '- Telefon: ' . $c['phone_href'] . "\n";
        $out .= '- E-mail: ' . $c['email'] . "\n";
        foreach ($c['hours'] as $h) {
            $out .= '- ' . $h[0] . ': ' . $h[1] . "\n";
        }
        foreach ($biz['social'] ?? [] as $s) {
            $out .= '- [' . $s['name'] . '](' . $s['url'] . ")\n";
        }
        return $out;
    }

    function hc_manifest_json(): string
    {
        $config = Flight::get('hc.config');
        $icon = function (string $file, string $size, string $purpose) {
            return ['src' => hc_asset('img/icons/' . $file), 'sizes' => $size, 'type' => 'image/png', 'purpose' => $purpose];
        };
        return (string) json_encode([
            'name'             => $config['name'],
            'short_name'       => 'HeartCore',
            'description'      => $config['description'],
            'lang'             => 'sr-Latn',
            'start_url'        => '/',
            'scope'            => '/',
            'display'          => 'browser',
            'background_color' => '#FBF8F3',
            'theme_color'      => '#FBF8F3',
            'icons'            => [
                $icon('icon-192.png', '192x192', 'any'),
                $icon('icon-512.png', '512x512', 'any'),
                $icon('icon-maskable-512.png', '512x512', 'maskable'),
            ],
        ], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
    }

    /** Per request random value that marks our own script tags for the CSP. */
    function hc_nonce(): string
    {
        static $nonce = null;
        if ($nonce === null) $nonce = rtrim(strtr(base64_encode(random_bytes(18)), '+/', '-_'), '=');
        return $nonce;
    }

    /**
     * Security headers for HTML pages, sent from PHP so that they do not depend on
     * the server's .htaccess.
     *   - CSP: scripts only from this site (plus the per request nonce); styles allow
     *     inline (the views use style attributes); frames only from Google Maps; no
     *     plugins, no <base>, forms post only here, DOM sinks need Trusted Types
     *   - HSTS only over HTTPS on the production host, without includeSubDomains
     *     (other host names under this domain are not ours to judge). The lifetime is
     *     security.hsts_max_age in app/data.php, one year by default, 0 turns it off.
     */
    function hc_html_headers(): void
    {
        if (headers_sent()) return;
        $https = hc_is_https();
        $csp = [
            "default-src 'self'",
            "script-src 'self' 'nonce-" . hc_nonce() . "' 'unsafe-inline'",
            "style-src 'self' 'unsafe-inline'",
            "img-src 'self' data:",
            "font-src 'self'",
            "media-src 'self'",
            "connect-src 'self'",
            "manifest-src 'self'",
            "frame-src https://www.google.com https://maps.google.com",
            "object-src 'none'",
            "base-uri 'none'",
            "form-action 'self'",
            "frame-ancestors 'self'",
            "require-trusted-types-for 'script'",
        ];
        if ($https) $csp[] = 'upgrade-insecure-requests';
        header('Content-Security-Policy: ' . implode('; ', $csp));
        header('X-Content-Type-Options: nosniff');
        header('X-Frame-Options: SAMEORIGIN');
        header('Referrer-Policy: strict-origin-when-cross-origin');
        header('Cross-Origin-Opener-Policy: same-origin');
        header('Permissions-Policy: camera=(), microphone=(), geolocation=(), payment=()');

        $age = (int) (Flight::get('hc.data')['security']['hsts_max_age'] ?? 31536000);
        if ($age > 0 && $https && hc_on_canonical_host()) {
            header('Strict-Transport-Security: max-age=' . $age);
        }
    }
}
