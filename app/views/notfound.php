<?php if (!defined('HC_ROOT')) { http_response_code(404); exit; } ?>
<main id="sadrzaj" tabindex="-1" style="padding-top:160px">
  <section class="hc-section bg-white">
    <div class="hc-container hc-container--tight" style="text-align:center">
      <?= hc_diamond(12, 'var(--hc-clay)') ?>
      <h1 class="hc-title hc-title--lg" style="margin-top:24px">Stranica<br><em>nije pronađena.</em></h1>
      <p style="margin-top:28px;font-size:16px;line-height:1.75;color:var(--hc-grey-700)">
        Tražena stranica ne postoji ili je premeštena. Vratite se na početnu i nastavite odatle.
      </p>
      <div style="margin-top:40px"><?= hc_btn('home', 'Na početnu') ?></div>
    </div>
  </section>
</main>
