<?php /** @var array $edu @var array $data */
if (!defined('HC_ROOT')) { http_response_code(404); exit; }

$e = $edu;
$otherKey = $e['key'] === 'edu-klasicni' ? 'edu-savremeni' : 'edu-klasicni';
$other = $data['education'][$otherKey];
?>
<main id="sadrzaj" tabindex="-1" style="padding-top:100px">
  <section class="hc-section bg-white" style="padding-top:60px">
    <div class="hc-container">
      <?= hc_crumb([['Početna', 'home'], ['Edukacija'], [$e['title']]]) ?>
      <!-- One heading: "Edukacija za ..." above the name of the method, so the page is not
           titled like the classes of the same name. -->
      <h1 class="hc-h">
        <span <?= hc_reveal() ?> style="display:block"><?= hc_eyebrow($e['subtitle'], false, 'margin-top:40px;display:block') ?></span>
        <span <?= hc_reveal(100, 'hc-title hc-title--lg') ?> style="display:block;margin-top:24px;max-width:1200px"><?= hc_e($e['title']) ?>.</span>
      </h1>
      <?php if ($e['intro'] !== ''): ?>
        <p <?= hc_reveal(200) ?> style="margin-top:32px;font-size:17px;line-height:1.75;color:var(--hc-grey-700);max-width:740px"><?= hc_e($e['intro']) ?></p>
      <?php endif; ?>

      <div <?= hc_reveal(350, 'edu-meta' . (count($e['meta']) === 2 ? ' edu-meta--2' : '')) ?> style="margin-top:64px">
        <?php foreach ($e['meta'] as [$k, $v]): ?>
          <div><small><?= hc_e($k) ?></small> <b><?= hc_e($v) ?></b></div>
        <?php endforeach; ?>
      </div>

      <?php if (!empty($e['photo'])): ?>
        <div <?= hc_reveal(150) ?> style="margin-top:clamp(40px,6vw,80px)">
          <?= hc_photo(['src' => $e['photo'], 'ratio' => '16 / 7', 'priority' => true, 'sizes' => '(max-width: 1320px) 92vw, 1208px',
                        'alt' => $e['photo_alt'] ?? ($e['title'] . ' - edukacija u HeartCore studiju')]) ?>
        </div>
      <?php endif; ?>
    </div>
  </section>

  <?php if (!empty($e['programs'])): ?>
  <!-- Programs (savremeni: Reformer i Mat) -->
  <section class="hc-section bg-paper">
    <div class="hc-container">
      <?= hc_eyebrow('Program') ?>
      <h2 class="hc-title hc-title--md" style="margin-top:16px;margin-bottom:56px;margin-left:-3px"><?= hc_e(implode(' i ', array_column($e['programs'], 'title'))) ?>.</h2>
      <div class="edu-modules">
        <?php foreach ($e['programs'] as $i => $pr): ?>
          <div class="edu-module edu-program hc-fade" data-delay="<?= $i * 70 ?>">
            <div style="display:flex;align-items:baseline;gap:16px">
              <span class="edu-module__no"><?= sprintf('%02d', $i + 1) ?>.</span>
              <h3><?= hc_e($pr['title']) ?></h3>
            </div>
            <div class="edu-program__lines">
              <?php foreach ($pr['lines'] as $line): ?><p><?= hc_e($line) ?></p><?php endforeach; ?>
            </div>
            <span class="edu-program__inc">Uključeno</span>
            <ul class="check-list">
              <?php foreach ($pr['includes'] as $item): ?>
                <li><?= hc_diamond(8, 'var(--hc-grey-500)') ?> <?= hc_e($item) ?></li>
              <?php endforeach; ?>
            </ul>
          </div>
        <?php endforeach; ?>
      </div>
    </div>
  </section>
  <?php endif; ?>

  <!-- with no program section in between, the white sections meet: no double padding -->
  <section class="hc-section bg-white"<?= empty($e['programs']) ? ' style="padding-top:0"' : '' ?>>
    <div class="hc-container">
      <?= hc_eyebrow('Drugi program') ?>
      <a href="<?= hc_e(hc_url($otherKey)) ?>" style="display:block;margin-top:24px">
        <div style="padding:32px 0;border-top:1px solid var(--hc-line);border-bottom:1px solid var(--hc-line);display:flex;justify-content:space-between;align-items:center;gap:24px;flex-wrap:wrap">
          <h2 class="hc-serif" style="font-size:clamp(28px,3vw,44px);font-weight:300"><span class="hc-sr">Edukacija: </span><?= hc_e($other['title']) ?></h2>
          <span style="font-size:12px;letter-spacing:.2em;text-transform:uppercase">Pogledajte →</span>
        </div>
      </a>
    </div>
  </section>

  <section class="bg-sand-soft" style="padding-block:var(--hc-section-py)">
    <div class="hc-container hc-container--narrow" style="text-align:center">
      <h2 class="hc-title hc-title--md">Zainteresovani za edukaciju?</h2>
      <p style="margin-top:24px;max-width:520px;margin-inline:auto;font-size:15px;line-height:1.7;color:var(--hc-grey-700)">Javite nam se za detalje o programu, terminima i naknadi.</p>
      <div style="margin-top:36px"><?= hc_btn('kontakt', 'Pišite nam') ?></div>
    </div>
  </section>
</main>
