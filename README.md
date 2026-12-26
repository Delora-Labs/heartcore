# HeartCore Studio: website

Server-rendered marketing site for HeartCore pilates studio (Beograd), built on
the [Flight](https://docs.flightphp.com/en/v3/) PHP microframework. Flight handles
routing, SEO-friendly URLs and per-page `<head>` metadata; pages are plain PHP views.

The design is ported from the original single-page prototype (`index.html`, kept
as a reference). Content comes from the supplied content document and the 19
change requests.

## Requirements

- PHP 8.1+
- Composer (a local `composer.phar` is bundled; install with it)
- For rebuilding photos and video only: Python 3 and ffmpeg/ffprobe on PATH
- For rebuilding the fonts only: Python 3 with `fonttools` and `brotli`
- For rebuilding the icons only: Python 3 with `numpy`

## Setup

```bash
php composer.phar install
```

## Run (local)

The **document root is the project root**. With PHP's built-in server:

```bash
php -S localhost:8000 index.php
```

Then open <http://localhost:8000>. On Apache/LiteSpeed, `.htaccess` rewrites every
request that is not a real file to the front controller.

## Structure

```
index.php             front controller: Flight routes, redirects, text files, favicon
app/
  config.php          site config: contact details, base_url (not part of a deploy)
  data.php            all page content (Serbian) and the business facts for SEO
  helpers.php         view helpers (URLs, photo/video/map/breadcrumb atoms, inline CSS)
  seo.php             titles, descriptions, canonical URLs, structured data, sitemap,
                      robots.txt, llms.txt, web manifest, response headers
  contact.php         contact form handler (validate, store, optional e-mail copy)
  views/              layout, nav/footer partials, one file per page
assets/
  .htaccess           long browser caching for everything in this folder
  css/ js/            styles, progressive-enhancement JS (video, menu, map)
  fonts/              the two typefaces as variable .woff2 (served from the site)
  img/                web photos (.webp) with narrower copies, posters, og*.jpg
  img/icons/          favicon and app icons
  video/              web clips (.mp4)
tools/
  build_media.py      builds assets/img and assets/video from the originals
  build_fonts.py      builds assets/fonts from the upstream font files
  build_icons.py      builds assets/img/icons
storage/
  contact-messages.php  submitted contact messages (created on first submit)
data/                 originals and supplied documents (not committed, not served)
```

## Pages / routes

| URL | Page |
| --- | --- |
| `/` | Početna |
| `/studio/vozdovac` | HeartCore, Voždovac |
| `/studio/dedinje` | HeartCore Classical *(USKORO)*, hidden for now, see Notes |
| `/o-pilates-metodi` | O Pilates metodi |
| `/o-nama` | O nama (misija, vizija, instruktori) |
| `/dragana-kanjevac` | Dragana Kanjevac (vlasnica) |
| `/usluge` | Usluge i cenovnik |
| `/edukacija/klasicni-pilates` · `/edukacija/savremeni-pilates` | Edukacija |
| `/kontakt` | Kontakt (forma) |
| `/studio` · `/edukacija` | 302 to the first page of the section |
| `/sitemap.xml` · `/robots.txt` · `/llms.txt` · `/site.webmanifest` | for search engines and apps |
| `/favicon.ico` · `/apple-touch-icon.png` | served from `assets/img/icons` |

## SEO

Everything lives in `app/seo.php`; views do not carry SEO text.

- **Title and description** per page: `hc_meta()`. A route may pass its own in
  `hc_render()`, otherwise the table there is used.
- **One address per page**: `hc_normalize_request()` answers with a 301 for
  `http`, `www.`, a trailing slash, upper case and `/index.php/...`, and every page
  prints its canonical URL. The origin comes from `base_url` in `app/config.php`.
  On any other host (localhost, a preview) nothing is redirected to the live site.
- **Structured data** (JSON-LD): `hc_schema()` builds the studio as a local
  business with address, opening hours and price range, the person page for
  Dragana Kanjevac, the price list as offers and the breadcrumb of each page.
  Address, coordinates, map link and social profiles are the `business` block at
  the top of `app/data.php`; opening hours come from `contact.hours` in the config.
- **Headings**: one `<h1>` per page. Class `hc-h` makes a heading tag look like
  the text it wraps, `hc-sr` holds text for screen readers and search engines only.
- **Images**: every photo has a real `alt` (in `app/data.php` or in the view).
- **Social preview**: `assets/img/og.jpg` for every page, or `og-<page>.jpg` when
  that file exists (`hc_social_image()`).
- **Search Console / Bing verification**: put the tokens in `business.verify` in
  `app/data.php` (`'google-site-verification' => '...'`), no template change needed.

### Switches (all optional, in `app/config.php`)

The site runs without any of these keys; `app/config.php` is not uploaded with a
deploy, so set them on the server only when needed.

| Key | Default | Effect |
| --- | --- | --- |
| `inline_css` | `true` | `false` links `assets/css/site.css` as a file instead of printing it in the page |
| `preload_fonts` | `false` | `true` asks for the three font files before the stylesheet is read |
| `html_lang` | `sr-Latn` | the `lang` of the pages |
| `canonical_redirects` | `true` | `false` turns off the redirects to the canonical address |
| `contact.notify` | not set | `true` or `false` overrides `business.contact_notify` in `app/data.php` (on): every contact message is also mailed to `contact.email`. Without this key only the live address sends mail |

`security.hsts_max_age` in `app/data.php` is the lifetime of the HTTPS-only promise
(`Strict-Transport-Security`), sent only over HTTPS on the production host. Set it
to `0` to stop sending it.

## Photos and video

Every photo slot on the site is one line in `tools/build_media.py`: source file,
crop aspect, width and focus point. The script crops and resizes the originals to
`.webp`, encodes the clips to H.264 `.mp4` (25 fps, muted except the reels) and
grabs the poster frames. To swap a photo, change its source in the table and run:

```bash
python tools/build_media.py --src "path/to/originals"            # only stale outputs
python tools/build_media.py --src "..." --only home-intro --force  # one slot
```

Originals (the 2026 studio shoot, about 700 MB) are not committed; keep
them in `data/media` (the default `--src`) or pass their folder.

- **Narrower copies.** Next to each photo the script writes copies named
  `<name>-<width>w.webp` (the `COPIES` table). `hc_img()` offers every copy it finds
  in `srcset`, so the browser downloads the smallest file that fills the frame. The
  views pass `sizes` (the width of the frame in the layout). A width added to or
  removed from `COPIES` needs no change in the views; `--prune` deletes copies that
  are no longer listed.
- The studio hero also has an upright crop (`vozdovac-hero-m`) for phones held
  upright: the same framing as the wide photo there, a third of the bytes.
- Photos and clips are shown in black and white by one CSS variable,
  `--hc-media-filter` in `assets/css/site.css`. Set it to `none` for colour.
  The home hero clip is the exception: it stays in its original colour.
- Home hero: a landscape clip (720p, or 1080p on large/dense screens) and a
  vertical cut for portrait phones, picked and started by `assets/js/site.js`.
  The poster frame shows first. The hero plays even with reduced motion (the
  client wants it moving); nothing plays with Save-Data. If the browser blocks
  autoplay (iOS Low Power Mode), it starts on the first tap, click or key press.
- `hc_video()` loops (O nama, O Pilates metodi) load and play only while on screen.
  Their poster is an ordinary lazy image under the clip.
- Reels on the home page play with sound on click and turn to colour while playing.
- The Google map (`hc_map()`) is added by `site.js` when its block comes near the
  screen; until then the block shows a link to the studio on Google Maps.

## Fonts

Cormorant Garamond and DM Sans are served from `assets/fonts` (three variable
`.woff2` files, about 108 kB in all), not from Google Fonts. `assets/css/site.css`
also defines stand-in families made of fonts already on the visitor's device and
scaled to the measures of the web fonts, so text does not move when the web fonts
arrive. If a font is rebuilt with other measures, the `size-adjust` values there
have to be measured again.

## Deploy

Upload `index.php`, `app/` (without `app/config.php`) and `assets/` over the
existing files. `vendor/`, `storage/`, `app/config.php` and the root `.htaccess`
stay as they are on the server. The root `.htaccess` there needs the line that closes
`storage/`, `app/`, `vendor/` and `tools/` (see the copy in this repo);
`/vendor/composer/installed.json` must answer 403. `assets/.htaccess` is part of the upload: it sets
a one-year browser cache for static files (every link carries `?v=<file time>`).
After a deploy check `curl -I https://<domain>/assets/js/site.js` for
`cache-control: public, max-age=31536000, immutable`.

## Notes / pending assets

- Studio II (HeartCore Classical, Dedinje) is hidden until its opening date is
  known: `'visible' => false` on the `dedinje` studio in `app/data.php`. Setting
  it to `true` brings back the nav dropdown, the home and footer entries, the
  contact card, `/studio/dedinje` and its sitemap entry.

- The instructor portraits (Milena, Jana) and the Joseph Pilates photo come
  from the earlier photo set; the new shoot has no individual instructor portraits.
- Contact messages are appended to `storage/contact-messages.php`. The file starts
  with a PHP line that answers 404, so it cannot be read over the web even where
  the server does not protect `storage/`. An older `storage/contact-messages.log`
  is moved into it and deleted on the first request. On the live address each message
  is also mailed to `contact.email` (see Switches); the server must be able to send
  mail for that.
- Set `base_url` in `app/config.php` to the production domain so canonical/OG
  URLs are absolute in production.
