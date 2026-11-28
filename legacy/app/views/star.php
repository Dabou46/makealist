<?php $title = 'Ta star'; ?>
<?php $initial = mb_strtoupper(mb_substr($star['name'], 0, 1)); ?>
<section class="star-stage<?= $star['revealed_at'] ? ' is-revealed is-instant' : '' ?>" data-star-stage>
  <div class="star-sky" aria-hidden="true">
    <?php for ($i = 0; $i < 14; $i++): ?><span class="twinkle t<?= $i ?>">✦</span><?php endfor ?>
  </div>

  <div class="star-intro">
    <p class="hero-kicker"><?= e($event['name']) ?> · le tirage des stars</p>
    <h1>Qui est ta star&nbsp;?</h1>
    <p class="muted">Clique sur le paquet pour le découvrir.</p>
  </div>

  <button type="button" class="gift" data-star-open aria-label="Ouvrir le paquet et découvrir ta star">
    <span class="gift-lid"><span class="gift-bow"></span></span>
    <span class="gift-box"></span>
    <span class="gift-glow"></span>
  </button>

  <div class="star-result" aria-live="polite">
    <p class="hero-kicker">Ta star est…</p>
    <span class="avatar star-avatar av-<?= $star['id'] % 6 ?>" aria-hidden="true"><?= e($initial) ?></span>
    <h1 class="star-name"><?= e($star['name']) ?></h1>
    <p class="star-text">Cette année, c'est pour <?= e($star['name']) ?> que tu prévois un cadeau un peu plus important.
      <?= e($star['name']) ?> n'en sait rien : chut&nbsp;!</p>
    <div class="inline-forms star-actions">
      <a class="btn primary" href="<?= url('/liste/' . $star['id']) ?>">Voir la liste de <?= e($star['name']) ?></a>
      <button type="button" class="btn" data-star-replay>Revoir l'animation</button>
    </div>
  </div>
</section>
