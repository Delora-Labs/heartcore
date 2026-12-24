# HeartCore Studio — website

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
index.php             front controller: Flight routes, SEO, sitemap/robots
app/
  config.php          site config: contact details, social
  data.php            all page content (Serbian), single source of truth
  helpers.php         view helpers (URLs, photo/video/eyebrow/diamond atoms)
  contact.php         contact form handler (validate + log + success)
  views/              layout, nav/footer partials, one file per page
assets/
  css/ js/            styles, progressive-enhancement JS (video playback too)
  img/                web photos (.webp) and video posters, og.jpg for social
  video/              web clips (.mp4)
tools/
  build_media.py      builds assets/img and assets/video from the originals
storage/
  contact-messages.log  submitted contact messages (created on first submit)
data/                 originals and supplied documents (not committed, not served)
```

## Pages / routes

| URL | Page |
| --- | --- |
| `/` | Početna |
| `/studio/vozdovac` | HeartCore — Voždovac |
| `/studio/dedinje` | HeartCore Classical *(USKORO)*, hidden for now, see Notes |
| `/o-pilates-metodi` | O Pilates metodi |
| `/o-nama` | O nama (misija, vizija, instruktori) |
| `/dragana-kanjevac` | Dragana Kanjevac (vlasnica) |
| `/usluge` | Usluge i cenovnik |
| `/edukacija/klasicni-pilates` · `/edukacija/savremeni-pilates` | Edukacija |
| `/kontakt` | Kontakt (forma) |
| `/sitemap.xml` · `/robots.txt` | SEO |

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

- Photos and clips are shown in black and white by one CSS variable,
  `--hc-media-filter` in `assets/css/site.css`. Set it to `none` for colour.
  The home hero clip is the exception: it stays in its original colour.
- Home hero: a landscape clip (720p, or 1080p on large/dense screens) and a
  vertical cut for portrait phones, picked and started by `assets/js/site.js`.
  The poster frame shows first. The hero plays even with reduced motion (the
  client wants it moving); nothing plays with Save-Data. If the browser blocks
  autoplay (iOS Low Power Mode), it starts on the first tap, click or key press.
- `hc_video()` loops (O nama, O Pilates metodi) load and play only while on screen.
- Reels on the home page play with sound on click and turn to colour while playing.

## Notes / pending assets

- Studio II (HeartCore Classical, Dedinje) is hidden until its opening date is
  known: `'visible' => false` on the `dedinje` studio in `app/data.php`. Setting
  it to `true` brings back the nav dropdown, the home and footer entries, the
  contact card, `/studio/dedinje` and its sitemap entry.

- The instructor portraits (Milena, Jana) and the Joseph Pilates photo come
  from the earlier photo set; the new shoot has no individual instructor portraits.
- The contact form logs to `storage/contact-messages.log`. To send real e-mail,
  swap the file write in `app/contact.php` for `mail()` / an SMTP library.
- Set `base_url` in `app/config.php` to the production domain so canonical/OG
  URLs are absolute in production.
