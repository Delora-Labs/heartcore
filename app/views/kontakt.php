<?php /** @var array $form @var array $config */
if (!defined('HC_ROOT')) { http_response_code(404); exit; }

$c = $config['contact'];
$v = $form['values'] ?? [];
$err = $form['errors'] ?? [];
$sent = !empty($form['sent']);
$studio = $v['studio'] ?? 'vozdovac';
$val = fn($k) => hc_e($v[$k] ?? '');
// Attributes that tie a field to its error message for screen readers.
$bad = fn($k) => isset($err[$k]) ? ' aria-invalid="true" aria-describedby="err-' . $k . '"' : '';
// Which element carries id="forma" (see the comment at the form).
$anchor = $sent ? 'status' : (isset($err['form']) ? 'alert' : 'block');
?>
<main id="sadrzaj" tabindex="-1" style="padding-top:100px">
  <section class="hc-section bg-white" style="padding-top:60px">
    <div class="hc-container">
      <?= hc_crumb([['Početna', 'home'], ['Kontakt']]) ?>
      <h1 class="hc-h">
        <span <?= hc_reveal() ?> style="display:block"><?= hc_eyebrow('Kontakt i zakazivanje', false, 'margin-top:40px;display:block') ?></span>
        <span <?= hc_reveal(100, 'hc-title hc-title--xl') ?> style="display:block;margin-top:24px">Razgovor pre<br><em>prvog časa.</em></span>
      </h1>
      <p <?= hc_reveal(200) ?> style="margin-top:32px;font-size:17px;line-height:1.75;color:var(--hc-grey-700);max-width:640px">
        Pošaljite poruku, javljamo se u toku istog dana. Ostavite par redova o tome šta tražite i preporučićemo termin i program koji vam najviše odgovaraju.
      </p>
    </div>
  </section>

  <section class="hc-section bg-paper" style="padding-top:0">
    <div class="hc-container">
      <div class="grid two-col" style="grid-template-columns:1.2fr 1fr;gap:clamp(40px,6vw,80px)">

        <!-- The form posts back to this page; "#forma" brings the answer into view. The id
             sits on what should be read first: the message that the form was sent or
             could not be saved (both can take focus, so the browser moves focus there
             by itself), otherwise on the form block. -->
        <div<?= $anchor === 'block' ? ' id="forma"' : '' ?> <?= hc_reveal() ?>>
          <?php if ($sent): ?>
            <div id="forma" data-form-status tabindex="-1" role="status" style="background:var(--hc-white);padding:clamp(32px,4vw,56px);border:1px solid var(--hc-line);text-align:center">
              <div style="padding:48px 0">
                <?= hc_diamond(14, 'var(--hc-clay)') ?>
                <h2 class="hc-serif" style="margin-top:28px;font-size:32px;font-weight:400">Hvala vam.</h2>
                <p style="margin-top:16px;font-size:14px;color:var(--hc-grey-700)">Vaša poruka je poslata. Javljamo se u najkraćem roku.</p>
                <div style="margin-top:32px"><?= hc_btn('kontakt', 'Pošaljite još jednu', 'ghost') ?></div>
              </div>
            </div>
          <?php else: ?>
            <form method="post" action="<?= hc_e(hc_url('kontakt')) ?>#forma" style="background:var(--hc-white);padding:clamp(32px,4vw,56px);border:1px solid var(--hc-line)" novalidate>
              <!-- honeypot -->
              <div style="position:absolute;left:-9999px" aria-hidden="true">
                <label>Website<input type="text" name="website" tabindex="-1" autocomplete="off"></label>
              </div>

              <?php if (isset($err['form'])): ?>
                <div id="forma" class="notice" data-form-status tabindex="-1" role="alert" style="margin-top:0"><?= hc_e($err['form']) ?></div>
              <?php endif; ?>

              <div class="field<?= isset($err['ime']) ? ' field--error' : '' ?>">
                <label for="f-ime">Ime i prezime <span class="field__req" aria-hidden="true">*</span></label>
                <input type="text" id="f-ime" name="ime" value="<?= $val('ime') ?>" autocomplete="name" required<?= $bad('ime') ?>>
                <?php if (isset($err['ime'])): ?><div class="field__err" id="err-ime"><?= hc_e($err['ime']) ?></div><?php endif; ?>
              </div>

              <div class="grid form-row" style="grid-template-columns:1fr 1fr;gap:24px">
                <div class="field<?= isset($err['email']) ? ' field--error' : '' ?>">
                  <label for="f-email">E-mail <span class="field__req" aria-hidden="true">*</span></label>
                  <input type="email" id="f-email" name="email" value="<?= $val('email') ?>" autocomplete="email" autocapitalize="none" spellcheck="false" required<?= $bad('email') ?>>
                  <?php if (isset($err['email'])): ?><div class="field__err" id="err-email"><?= hc_e($err['email']) ?></div><?php endif; ?>
                </div>
                <div class="field">
                  <label for="f-telefon">Telefon</label>
                  <input type="tel" id="f-telefon" name="telefon" value="<?= $val('telefon') ?>" autocomplete="tel">
                </div>
              </div>

              <?php if (hc_studio_visible('dedinje')): ?>
              <div class="field">
                <span class="field__label" id="l-studio">Studio</span>
                <div class="studio-toggle" data-studio-toggle role="group" aria-labelledby="l-studio">
                  <?php foreach ([['vozdovac', 'Voždovac']] as [$k, $l]): ?>
                    <button type="button" data-value="<?= $k ?>" class="<?= $studio === $k ? 'is-on' : '' ?>" aria-pressed="<?= $studio === $k ? 'true' : 'false' ?>"><?= hc_e($l) ?></button>
                  <?php endforeach; ?>
                </div>
                <input type="hidden" name="studio" data-studio-input value="<?= hc_e($studio) ?>">
              </div>
              <?php else: ?>
              <input type="hidden" name="studio" value="vozdovac">
              <?php endif; ?>

              <div class="field<?= isset($err['poruka']) ? ' field--error' : '' ?>">
                <label for="f-poruka">Poruka <span class="field__req" aria-hidden="true">*</span></label>
                <textarea id="f-poruka" name="poruka" rows="5" required<?= $bad('poruka') ?>><?= $val('poruka') ?></textarea>
                <?php if (isset($err['poruka'])): ?><div class="field__err" id="err-poruka"><?= hc_e($err['poruka']) ?></div><?php endif; ?>
              </div>

              <div style="margin-top:32px">
                <button type="submit" class="hc-btn"><span>Pošaljite poruku</span>
                  <svg viewBox="0 0 18 6" fill="none" aria-hidden="true"><path d="M0 3H17M17 3L14 1M17 3L14 5" stroke="currentColor" stroke-width="1"/></svg>
                </button>
              </div>
            </form>
          <?php endif; ?>
        </div>

        <div <?= hc_reveal(150) ?>>
          <h2 class="hc-h"><?= hc_eyebrow('Kontakt informacije') ?></h2>
          <div style="margin-top:32px;display:flex;flex-direction:column;gap:36px">
            <div class="contact-block">
              <h3><a href="<?= hc_e(hc_url('vozdovac')) ?>">HeartCore - Voždovac</a></h3>
              <div style="margin-top:16px;display:flex;flex-direction:column;gap:10px">
                <div class="row"><span>Adresa</span><span>Vojvode Stepe 259, Beograd</span></div>
                <div class="row"><span>Telefon</span><span><a href="tel:<?= hc_e($c['phone_href']) ?>"><?= hc_e($c['phone_display']) ?></a></span></div>
                <div class="row"><span>E-mail</span><span><a href="mailto:<?= hc_e($c['email']) ?>"><?= hc_e($c['email']) ?></a></span></div>
                <?php foreach ($c['hours'] as [$day, $time]): ?>
                  <div class="row"><span><?= hc_e($day) ?></span><span><?= hc_e($time) ?></span></div>
                <?php endforeach; ?>
              </div>
            </div>
            <?php if (hc_studio_visible('dedinje')): ?>
            <div class="contact-block">
              <h3>HeartCore Classical</h3>
              <div style="margin-top:16px;display:flex;flex-direction:column;gap:10px">
                <div class="row"><span>Status</span><span>Uskoro otvaramo</span></div>
              </div>
            </div>
            <?php endif; ?>
          </div>
        </div>
      </div>
    </div>
  </section>

  <section class="bg-black">
    <?= hc_map('Mapa: HeartCore pilates studio, Vojvode Stepe 259, Beograd', 'height:460px') ?>
  </section>
</main>
