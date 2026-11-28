<?php
$title = "Case $day";
$prev = max(array_merge([0], array_filter($opened, fn ($d) => $d < $day)));
$next = min(array_merge([99], array_filter($opened, fn ($d) => $d > $day)));
?>
<section class="card narrow door-page">
  <p class="door-big" aria-hidden="true"><?= $day ?></p>
  <p class="hero-kicker"><?= e($word[0]) ?> · <?= date_fr(advent_door_date($event, $day)) ?></p>
  <?php // Espaces insécables : pas de « : » ou de « ? » seul en début de ligne. ?>
  <p class="door-word"><?= str_replace([' :', ' ?', ' !', ' »', '« '], ["\u{a0}:", "\u{a0}?", "\u{a0}!", "\u{a0}»", "«\u{a0}"], e($word[1])) ?></p>
  <?php if (isset($word[2])): ?>
    <details class="door-answer">
      <summary>Voir la réponse</summary>
      <p><?= e($word[2]) ?></p>
    </details>
  <?php endif ?>

  <?php foreach ($entries as $entry): ?>
    <figure class="door-photo">
      <?php if ($entry['file']): ?>
        <img src="<?= url('/avent/photo/' . $entry['id']) ?>" alt="<?= e($entry['caption'] ?: 'Photo de famille') ?>" loading="lazy">
      <?php endif ?>
      <?php if ($entry['caption']): ?><figcaption><?= nl2br(e($entry['caption'])) ?></figcaption><?php endif ?>
      <p class="muted">Glissé dans la case par <?= e($entry['author']) ?><?= $entry['family_name'] ? ' · ' . e($entry['family_name']) : '' ?></p>
    </figure>
  <?php endforeach ?>

  <div class="door-nav">
    <?php if ($prev): ?><a class="btn small" href="<?= url('/avent/' . $prev) ?>">‹ Case <?= $prev ?></a><?php else: ?><span></span><?php endif ?>
    <a class="btn small" href="<?= url('/avent') ?>">Le calendrier</a>
    <?php if ($next < 99): ?><a class="btn small" href="<?= url('/avent/' . $next) ?>">Case <?= $next ?> ›</a><?php else: ?><span></span><?php endif ?>
  </div>
</section>
