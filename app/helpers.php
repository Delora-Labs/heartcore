<?php
/**
 * HeartCore - view helpers. Loaded globally via composer "files" autoload.
 * Small, dependency-free functions for escaping, URLs and the repeating
 * markup atoms ported from the original prototype (photo, eyebrow, diamond…).
 */

if (!function_exists('hc_e')) {

    /** Canonical map of page key => path. Single source of truth for links. */
    function hc_routes(): array
    {
        return [
            'home'          => '/',
            'vozdovac'      => '/studio/vozdovac',
            'dedinje'       => '/studio/dedinje',
            'metoda'        => '/o-pilates-metodi',
            'about'         => '/o-nama',
            'dragana'       => '/dragana-kanjevac',
            'usluge'        => '/usluge',
            'edu-klasicni'  => '/edukacija/klasicni-pilates',
            'edu-savremeni' => '/edukacija/savremeni-pilates',
            'kontakt'       => '/kontakt',
        ];
    }

    function hc_url(string $key): string
    {
        $r = hc_routes();
        return $r[$key] ?? '/';
    }

    function hc_e(?string $s): string
    {
        return htmlspecialchars((string) $s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }

    function hc_asset(string $path): string
    {
        $path = ltrim($path, '/');
        $full = dirname(__DIR__) . '/assets/' . $path;
        $v = @filemtime($full) ?: 1;
        return '/assets/' . $path . '?v=' . $v;
    }

    /** True if $key is the active page (or a parent of it). */
    function hc_is_active(string $current, string $key, array $children = []): bool
    {
        if ($current === $key) return true;
        return in_array($current, $children, true);
    }

    /** False for a studio hidden with 'visible' => false in app/data.php (Studio II
     *  until it opens). Views and routes ask this before showing a studio. */
    function hc_studio_visible(string $key): bool
    {
        $s = Flight::get('hc.data')['studios'][$key] ?? null;
        return $s !== null && ($s['visible'] ?? true);
    }

    /** At most $max characters of $text, cut at a word and closed with an ellipsis. */
    function hc_excerpt(string $text, int $max = 155): string
    {
        $text = trim((string) preg_replace('/\s+/u', ' ', $text));
        if (mb_strlen($text, 'UTF-8') <= $max) return $text;
        $cut = mb_substr($text, 0, $max - 1, 'UTF-8');
        $sp  = mb_strrpos($cut, ' ', 0, 'UTF-8');
        if ($sp !== false && $sp > $max * 0.6) $cut = mb_substr($cut, 0, $sp, 'UTF-8');
        return rtrim($cut, " ,;:-") . '…';
    }

    /**
     * One image of /assets/img with its narrower copies, ready for an <img> tag.
     * $name is the basename without extension. tools/build_media.py writes the copies
     * as <name>-<width>w.webp; every copy that exists is offered in srcset, so a new
     * width needs no change here or in the views.
     * Returns ['src' => url, 'srcset' => 'url 480w, ...' or '', 'w' => px, 'h' => px].
     */
    function hc_img(string $name, string $ext = 'webp'): array
    {
        static $copies = null, $done = [];
        $key = $name . '.' . $ext;
        if (isset($done[$key])) return $done[$key];

        $dir = dirname(__DIR__) . '/assets/img/';
        if ($copies === null) {
            $copies = [];
            foreach (@scandir($dir) ?: [] as $f) {
                if (preg_match('/^(.+)-(\d{3,4})w\.webp$/', $f, $m)) $copies[$m[1]][(int) $m[2]] = $f;
            }
        }
        $size = @getimagesize($dir . $key);
        $w = is_array($size) ? (int) $size[0] : 0;
        $h = is_array($size) ? (int) $size[1] : 0;

        $srcset = '';
        if ($ext === 'webp' && $w > 0 && !empty($copies[$name])) {
            $set = $copies[$name];
            ksort($set);
            $parts = [];
            foreach ($set as $cw => $file) {
                if ($cw < $w) $parts[] = hc_asset('img/' . $file) . ' ' . $cw . 'w';
            }
            if ($parts) {
                $parts[] = hc_asset('img/' . $key) . ' ' . $w . 'w';
                $srcset = implode(', ', $parts);
            }
        }
        return $done[$key] = ['src' => hc_asset('img/' . $key), 'srcset' => $srcset, 'w' => $w, 'h' => $h];
    }

    /**
     * The attributes of an <img> for hc_img() data: src, srcset with sizes, the pixel
     * size (so the browser reserves the space before the file arrives), alt and loading.
     * $priority marks the largest image above the fold: loaded first, never lazily.
     */
    function hc_img_attrs(array $img, string $alt, string $sizes = '', bool $lazy = true, bool $priority = false): string
    {
        $a = ' src="' . hc_e($img['src']) . '"';
        if ($img['srcset'] !== '') {
            $a .= ' srcset="' . hc_e($img['srcset']) . '" sizes="' . hc_e($sizes !== '' ? $sizes : '100vw') . '"';
        }
        if ($img['w'] > 0 && $img['h'] > 0) $a .= ' width="' . $img['w'] . '" height="' . $img['h'] . '"';
        $a .= ' alt="' . hc_e($alt) . '"';
        if ($priority)  $a .= ' fetchpriority="high"';
        elseif ($lazy)  $a .= ' loading="lazy" decoding="async"';
        else            $a .= ' decoding="async"';
        return $a;
    }

    /**
     * Render a photo block. $src is a basename of a .webp in /assets/img (no
     * extension, built by tools/build_media.py), or null for the decorative placeholder.
     *   sizes     the width the photo takes in the layout, as an <img sizes> value
     *   priority  true for the main image of a page (see hc_img_attrs)
     *   portrait  basename of an upright crop of the same photo, served to phones held
     *             upright in place of the wide file (of which they would show a third);
     *             portrait_sizes is its width in the layout, portrait_media the screens
     *             that get it
     */
    function hc_photo(array $o = []): string
    {
        $src     = $o['src']     ?? null;
        $ratio   = $o['ratio']   ?? '4 / 5';
        $variant = $o['variant'] ?? 'default';   // default | dark | sand
        $label   = $o['label']   ?? '';
        $alt     = $o['alt']     ?? $label;
        $class   = $o['class']   ?? '';
        $eager   = !empty($o['eager']) || !empty($o['priority']);
        $style   = $o['style']   ?? '';

        $cls = 'hc-photo';
        if ($variant === 'dark') $cls .= ' hc-photo--dark';
        if (!$src) $cls .= ' hc-photo--placeholder';
        if ($class) $cls .= ' ' . $class;

        $st = 'aspect-ratio:' . $ratio . ';' . $style;

        $html = '<figure class="' . hc_e($cls) . '" style="' . hc_e($st) . '">';
        if ($src) {
            $img = '<img' . hc_img_attrs(hc_img($src), $alt, $o['sizes'] ?? '', !$eager, !empty($o['priority'])) . '>';
            $p = !empty($o['portrait']) ? hc_img($o['portrait']) : null;
            if ($p !== null && $p['w'] > 0) {
                $media = $o['portrait_media'] ?? '(orientation: portrait) and (max-width: 430px)';
                $html .= '<picture><source media="' . hc_e($media) . '"'
                       . ' srcset="' . hc_e($p['srcset'] !== '' ? $p['srcset'] : $p['src']) . '"'
                       . ($p['srcset'] !== '' ? ' sizes="' . hc_e($o['portrait_sizes'] ?? '100vw') . '"' : '')
                       . ' width="' . $p['w'] . '" height="' . $p['h'] . '">'
                       . $img . '</picture>';
            } else {
                $html .= $img;
            }
        }
        if ($label) $html .= '<figcaption class="hc-photo__label">' . hc_e($label) . '</figcaption>';
        $html .= '</figure>';
        return $html;
    }

    /** A short muted video loop in a photo frame. site.js plays it only while it is
     *  on screen (never with reduced motion or Save-Data); until then the poster shows.
     *  The poster is an ordinary lazy image under the clip, not a poster attribute,
     *  because a poster is fetched at once, wherever on the page the clip is.
     *  $src is a basename in /assets/video, $poster a basename in /assets/img. */
    function hc_video(array $o): string
    {
        $ratio = $o['ratio'] ?? '4 / 5';
        $alt   = $o['alt']   ?? '';
        $cls   = 'hc-photo hc-photo--video' . (!empty($o['class']) ? ' ' . $o['class'] : '');

        return '<figure class="' . hc_e($cls) . '" style="aspect-ratio:' . hc_e($ratio) . '">'
             . '<img' . hc_img_attrs(hc_img($o['poster']), $alt, $o['sizes'] ?? '') . '>'
             . '<video muted loop playsinline preload="none" data-autoplay aria-hidden="true" tabindex="-1">'
             . '<source src="' . hc_e(hc_asset('video/' . $o['src'] . '.mp4')) . '" type="video/mp4">'
             . '</video></figure>';
    }

    function hc_eyebrow(string $text, bool $light = false, string $style = ''): string
    {
        $cls = 'hc-eyebrow' . ($light ? ' hc-eyebrow--light' : '');
        return '<span class="' . $cls . '"' . ($style ? ' style="' . hc_e($style) . '"' : '') . '>' . hc_e($text) . '</span>';
    }

    function hc_diamond(int $size = 10, string $color = 'currentColor'): string
    {
        return '<svg class="hc-diamond" width="' . $size . '" height="' . $size . '" viewBox="0 0 10 10" aria-hidden="true">'
             . '<rect x="5" y="0" width="7.07" height="7.07" transform="rotate(45 5 0)" fill="none" stroke="' . hc_e($color) . '" stroke-width="0.7"/></svg>';
    }

    /** Reveal-on-scroll wrapper attributes. Usage: <div <?= hc_reveal(150) ?>> */
    function hc_reveal(int $delay = 0, string $extraClass = ''): string
    {
        $cls = 'hc-fade' . ($extraClass ? ' ' . $extraClass : '');
        return 'class="' . hc_e($cls) . '" data-delay="' . $delay . '"';
    }

    function hc_link_arrow(string $key, string $text, bool $light = false): string
    {
        $cls = 'hc-link-arrow' . ($light ? ' hc-link-arrow--light' : '');
        return '<a href="' . hc_e(hc_url($key)) . '" class="' . $cls . '"><span>' . hc_e($text) . '</span>'
             . '<svg width="22" height="8" viewBox="0 0 22 8" fill="none" aria-hidden="true">'
             . '<path d="M0 4H21M21 4L17 1M21 4L17 7" stroke="currentColor" stroke-width="1"/></svg></a>';
    }

    function hc_btn(string $key, string $text, string $variant = 'solid'): string
    {
        $cls = 'hc-btn';
        if ($variant === 'ghost') $cls .= ' hc-btn--ghost';
        if ($variant === 'invert') $cls .= ' hc-btn--invert';
        if ($variant === 'ghost-light') $cls .= ' hc-btn--ghost-light';
        return '<a href="' . hc_e(hc_url($key)) . '" class="' . $cls . '"><span>' . hc_e($text) . '</span>'
             . '<svg viewBox="0 0 18 6" fill="none" aria-hidden="true"><path d="M0 3H17M17 3L14 1M17 3L14 5" stroke="currentColor" stroke-width="1"/></svg></a>';
    }

    /**
     * Breadcrumb trail as a labelled <nav>. $items is a list of [label, page key or null];
     * the last one is the current page, one without a key is plain text.
     */
    function hc_crumb(array $items, bool $light = false, string $style = ''): string
    {
        $items = array_values($items);
        $last  = count($items) - 1;
        $html  = '<nav class="hc-crumb' . ($light ? ' hc-crumb--light' : '') . '" aria-label="Putanja"'
               . ($style ? ' style="' . hc_e($style) . '"' : '') . '>';
        foreach ($items as $i => $it) {
            $label = (string) $it[0];
            $key   = $it[1] ?? null;
            if ($i > 0) $html .= '<span aria-hidden="true"> - </span>';
            if ($i === $last)      $html .= '<span class="cur" aria-current="page">' . hc_e($label) . '</span>';
            elseif ($key !== null) $html .= '<a href="' . hc_e(hc_url($key)) . '">' . hc_e($label) . '</a>';
            else                   $html .= '<span>' . hc_e($label) . '</span>';
        }
        return $html . '</nav>';
    }

    /**
     * The studio on Google Maps. The map itself (a heavy third-party frame) is added by
     * site.js when the block comes near the screen. Until then, and without JavaScript,
     * the block shows a link that opens the studio's listing in Google Maps.
     * What the map searches for and where the link goes: business.map_query and
     * business.map_url in app/data.php.
     */
    function hc_map(string $title, string $style = ''): string
    {
        $biz   = Flight::get('hc.data')['business'] ?? [];
        $query = (string) ($biz['map_query'] ?? (($biz['street'] ?? 'Vojvode Stepe 259') . ', ' . ($biz['city'] ?? 'Beograd')));
        $src   = 'https://www.google.com/maps?q=' . rawurlencode($query) . '&output=embed';
        $href  = (string) ($biz['map_url'] ?? ('https://www.google.com/maps/search/?api=1&query=' . rawurlencode($query)));

        return '<div class="hc-map" data-map data-src="' . hc_e($src) . '" data-title="' . hc_e($title) . '"'
             . ($style ? ' style="' . hc_e($style) . '"' : '') . '>'
             . '<a class="hc-link-arrow hc-link-arrow--light" href="' . hc_e($href) . '" target="_blank" rel="noopener">'
             . '<span>Otvorite u Google mapama</span>'
             . '<svg width="22" height="8" viewBox="0 0 22 8" fill="none" aria-hidden="true">'
             . '<path d="M0 4H21M21 4L17 1M21 4L17 7" stroke="currentColor" stroke-width="1"/></svg></a>'
             . '</div>';
    }

    /**
     * The stylesheet as text for a <style> tag in the page head: comments and spare
     * white space removed, and every file it names under /assets/ (the fonts) given
     * the same ?v= stamp as hc_asset(), so a rebuilt font gets a new address. Printed
     * inline the styles arrive with the HTML and the first paint does not wait for one
     * more request. 'inline_css' => false in app/config.php goes back to a <link>.
     */
    function hc_css_inline(): string
    {
        $css = (string) @file_get_contents(dirname(__DIR__) . '/assets/css/site.css');
        $css = (string) preg_replace('~/\*.*?\*/~s', '', $css);
        $css = (string) preg_replace('~\s+~', ' ', $css);
        $css = (string) preg_replace('~ ?([{};,]) ?~', '$1', $css);
        $css = (string) preg_replace_callback('~url\("/assets/([^"?#]+)"\)~', function (array $m): string {
            return 'url("' . hc_asset($m[1]) . '")';
        }, $css);
        return trim(str_replace([';}', '</'], ['}', '<\\/'], $css));
    }
}
