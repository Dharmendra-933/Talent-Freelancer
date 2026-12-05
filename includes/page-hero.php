<?php /* Expects $hero = ['eyebrow' => .., 'title' => .., 'sub' => ..] */ ?>
<section class="page-hero">
  <div class="aurora a1" aria-hidden="true"></div><div class="aurora a2" aria-hidden="true"></div><div class="noise" aria-hidden="true"></div>
  <div class="container">
    <?php if (!empty($hero['eyebrow'])): ?><span class="x-eyebrow"><?= e(t($hero['eyebrow'])) ?></span><?php endif; ?>
    <h1><?= e(t($hero['title'])) ?></h1>
    <?php if (!empty($hero['sub'])): ?><p><?= e(t($hero['sub'])) ?></p><?php endif; ?>
  </div>
</section>
