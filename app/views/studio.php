<?php /** @var array $studio @var array $config @var array $data */
if (!defined('HC_ROOT')) { http_response_code(404); exit; }

$s = $studio;
$c = $config['contact'];

if (!$s['open']):
  /* Dedinje - change request #8: not open yet, show only "USKORO". */
?>
<main id="sadrzaj" tabindex="-1" style="padding-top:0">
  <section class="soon-hero">
    <div class="soon-hero__bg"><?= hc_photo(['src' => $s['hero'], 'ratio' => 'auto', 'variant' => 'dark', 'priority' => true, 'sizes' => 'max(100vw, 105vh)',
                                              'alt' => $s['hero_alt'] ?? ($s['name'] . ' - uskoro'), 'style' => 'width:100%;height:100%']) ?></div>
    <div class="soon-hero__inner hc-container hc-container--narrow">
      <span class="badge-soon" style="background:var(--hc-white)">Uskoro</span>
      <h1 class="hc-title hc-title--xl hc-title--light" style="margin-top:28px"><?= hc_e($s['name']) ?></h1>
      <p style="margin-top:32px;max-width:620px;margin-inline:auto;font-size:16px;line-height:1.75;color:rgba(250,250,250,.85)">
        <?= hc_e($s['lead']) ?>
      </p>
      <div style="margin-top:40px;display:flex;gap:16px;justify-content:center;flex-wrap:wrap">
        <?= hc_btn('vozdovac', 'Posetite Voždovac', 'invert') ?>
        <?= hc_btn('kontakt', 'Pišite nam', 'ghost-light') ?>
      </div>
    </div>
  </section>

  <section class="hc-section bg-white">
    <div class="hc-container hc-container--tight" style="text-align:center">
      <?= hc_eyebrow($s['eyebrow']) ?>
      <h2 class="hc-title hc-title--sm" style="margin-top:20px">Klasičan studio<br><em>uskoro.</em></h2>
      <p style="margin-top:28px;font-size:16px;line-height:1.85;color:var(--hc-grey-700)"><?= hc_e($s['body']) ?></p>
      <ul class="check-list" style="margin-top:36px;display:inline-flex;text-align:left">
        <?php foreach ($s['spec'] as $item): ?>
          <li><?= hc_diamond(8, 'var(--hc-grey-500)') ?> <?= hc_e($item) ?></li>
        <?php endforeach; ?>
      </ul>
    </div>
  </section>
</main>
<?php
  return;
endif;

/* Voždovac - full studio page */
$alts = $s['photo_alts'] ?? [];
?>
<main id="sadrzaj" tabindex="-1" style="padding-top:0">
  <section style="position:relative;min-height:80vh;color:var(--hc-white)">
    <div style="position:absolute;inset:0;overflow:hidden">
      <!-- The main image of the page: loaded first, in the width the screen needs. Phones
           held upright get the middle of the photo as a file of its own: the frame there
           is about 730 px tall, so the wide photo would show only its middle third. -->
      <?= hc_photo(['src' => $s['hero'], 'ratio' => 'auto', 'variant' => 'dark', 'priority' => true, 'sizes' => 'max(100vw, 120vh)',
                    'portrait' => $s['hero_portrait'] ?? null, 'portrait_sizes' => 'max(100vw, 450px)',
                    'alt' => $s['hero_alt'] ?? ($s['name'] . ' - ' . $s['place']), 'style' => 'width:100%;height:100%']) ?>
      <div style="position:absolute;inset:0;background:linear-gradient(180deg,rgba(0,0,0,.6) 0%,rgba(0,0,0,.38) 38%,rgba(0,0,0,.82) 100%)"></div>
    </div>
    <div style="position:relative;min-height:80vh;display:flex;flex-direction:column;justify-content:flex-end;padding-bottom:clamp(60px,10vh,120px);padding-top:200px">
      <div class="hc-container">
        <?= hc_crumb([['Početna', 'home'], [hc_studio_visible('dedinje') ? 'Studiji' : 'Studio'], [$s['place']]], true, 'margin-bottom:32px') ?>
        <h1 class="hc-h">
          <span <?= hc_reveal(150) ?> style="display:block"><?= hc_eyebrow($s['heading'] ?? $s['tagline'], true) ?></span>
          <span <?= hc_reveal(300, 'hc-title hc-title--xl hc-title--light') ?> style="display:block;margin-top:28px"><?= hc_e($s['name']) ?><br><em><?= hc_e($s['place']) ?>.</em></span>
        </h1>
        <p <?= hc_reveal(500) ?> style="margin-top:32px;max-width:680px;font-size:17px;line-height:1.7;color:rgba(250,250,250,.85)"><?= hc_e($s['lead']) ?></p>
      </div>
    </div>
  </section>

  <section class="hc-section bg-white">
    <div class="hc-container">
      <div class="grid two-col" style="grid-template-columns:1fr 1.4fr;gap:clamp(40px,8vw,120px)">
        <div>
          <div <?= hc_reveal() ?>><?= hc_eyebrow($s['tagline']) ?></div>
          <h2 <?= hc_reveal(100, 'hc-serif') ?> style="margin-top:20px;font-size:clamp(36px,4vw,52px);font-weight:300;line-height:1.05">Prostor osmišljen za <em>tišinu i fokus.</em></h2>
        </div>
        <div>
          <p <?= hc_reveal(150) ?> style="font-size:15px;line-height:1.85;color:var(--hc-grey-700)"><?= hc_e($s['body']) ?></p>
          <ul <?= hc_reveal(250, 'spec-list') ?>>
            <?php foreach ($s['spec'] as $item): ?>
              <li><?= hc_diamond(8, 'var(--hc-grey-500)') ?> <?= hc_e($item) ?></li>
            <?php endforeach; ?>
          </ul>
        </div>
      </div>
    </div>
  </section>

  <!-- GALLERY - change request #4: 2-3 photos of the studio -->
  <section class="hc-section bg-paper">
    <div class="hc-container">
      <h2 class="hc-h"><?= hc_eyebrow('Galerija') ?></h2>
      <div class="grid" style="grid-template-columns:1.4fr 1fr;gap:16px" data-gallery>
        <?= hc_photo(['src' => $s['photos'][1], 'ratio' => '3 / 4', 'alt' => $alts[1] ?? ($s['place'] . ' - studio'), 'sizes' => '(max-width: 500px) calc(58.4vw - 32px), (max-width: 1320px) 53.7vw, 700px']) ?>
        <div class="grid" style="grid-template-rows:1fr 1fr;gap:16px">
          <?= hc_photo(['src' => $s['photos'][2], 'ratio' => 'auto', 'variant' => 'sand', 'style' => 'height:100%', 'alt' => $alts[2] ?? ($s['place'] . ' - oprema'), 'sizes' => '(max-width: 500px) calc(45.4vw - 35px), (max-width: 1320px) calc(41.8vw - 16px), 532px']) ?>
          <?= hc_photo(['src' => $s['photos'][3], 'ratio' => 'auto', 'style' => 'height:100%', 'alt' => $alts[3] ?? ($s['place'] . ' - detalj'), 'sizes' => '(max-width: 500px) calc(45.4vw - 35px), (max-width: 1320px) calc(41.8vw - 16px), 532px']) ?>
        </div>
      </div>
    </div>
  </section>

  <!-- INFO -->
  <section class="hc-section bg-black">
    <div class="hc-container">
      <div class="grid two-col" style="grid-template-columns:1fr 1fr;gap:clamp(40px,6vw,80px)">
        <div>
          <?= hc_eyebrow('Lokacija i kontakt', true) ?>
          <h2 class="hc-serif hc-title--light" style="margin-top:20px;font-size:clamp(36px,4vw,56px);font-weight:300;line-height:1.05">Posetite nas.</h2>
          <div style="margin-top:40px;display:flex;flex-direction:column;gap:24px;font-size:14px">
            <?php foreach ([['Adresa', $s['addr'], ''], ['Telefon', $c['phone_display'], 'tel:' . $c['phone_href']], ['E-mail', $c['email'], 'mailto:' . $c['email']]] as [$k, $v, $href]): ?>
              <div style="display:flex;gap:24px">
                <span style="width:100px;flex:0 0 100px;font-size:11px;letter-spacing:.18em;text-transform:uppercase;color:rgba(250,250,250,.5);padding-top:4px"><?= hc_e($k) ?></span>
                <span style="font-size:15px;color:var(--hc-white)"><?php if ($href !== ''): ?><a href="<?= hc_e($href) ?>"><?= hc_e($v) ?></a><?php else: ?><?= hc_e($v) ?><?php endif; ?></span>
              </div>
            <?php endforeach; ?>
          </div>
          <div style="margin-top:40px;padding-top:32px;border-top:1px solid rgba(250,250,250,.15)">
            <?= hc_eyebrow('Radno vreme', true) ?>
            <div style="margin-top:20px;display:flex;flex-direction:column;gap:14px">
              <?php foreach ($c['hours'] as [$day, $time]): ?>
                <div style="display:flex;justify-content:space-between;padding-bottom:14px;border-bottom:1px solid rgba(250,250,250,.08);font-size:14px">
                  <span style="color:rgba(250,250,250,.7)"><?= hc_e($day) ?></span>
                  <span class="hc-serif" style="font-size:18px"><?= hc_e($time) ?></span>
                </div>
              <?php endforeach; ?>
            </div>
          </div>
          <div style="margin-top:40px"><?= hc_btn('kontakt', 'Zakažite čas', 'invert') ?></div>
        </div>
        <div>
          <?= hc_map('Mapa: HeartCore pilates studio, ' . $s['addr'], 'height:100%;min-height:420px') ?>
        </div>
      </div>
    </div>
  </section>

  <!-- OTHER STUDIO (only while Studio II is visible) -->
  <?php if (hc_studio_visible('dedinje')): ?>
  <section class="hc-section bg-white">
    <div class="hc-container">
      <?= hc_eyebrow('Drugi studio') ?>
      <?php $other = $data['studios']['dedinje']; ?>
      <a href="<?= hc_e(hc_url($other['key'])) ?>" style="display:block;margin-top:24px">
        <div class="grid" style="grid-template-columns:1fr 1.6fr;gap:32px;align-items:center;padding:32px 0;border-top:1px solid var(--hc-line);border-bottom:1px solid var(--hc-line)">
          <?= hc_photo(['src' => $other['photos'][0], 'ratio' => '3 / 2', 'alt' => $other['name'], 'sizes' => '(max-width: 1440px) 35vw, 460px']) ?>
          <div style="display:flex;justify-content:space-between;align-items:center;gap:24px">
            <div>
              <span style="font-size:11px;letter-spacing:.2em;text-transform:uppercase;color:var(--hc-grey-500)">Studio II · uskoro</span>
              <h2 class="hc-serif" style="margin-top:8px;font-size:clamp(32px,4vw,60px);font-weight:300"><?= hc_e($other['name']) ?></h2>
            </div>
            <span style="font-size:12px;letter-spacing:.2em;text-transform:uppercase">Pogledajte →</span>
          </div>
        </div>
      </a>
    </div>
  </section>
  <?php endif; ?>
</main>
