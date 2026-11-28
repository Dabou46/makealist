<?php $title = 'Tirage des stars'; ?>
<div class="head">
  <h1>Tirage des stars</h1>
  <a class="btn" href="<?= url('/admin') ?>">Retour à la gestion</a>
</div>

<?php if (!$draw): ?>
<p class="hint">Chaque participant se verra attribuer au hasard une « star » parmi les autres participants : une personne pour qui il prévoit un plus beau cadeau.
  Personne ne se tire soi-même, et jamais deux personnes l'une pour l'autre. Chacun reçoit un e-mail pour découvrir sa star ;
  <strong>même toi, tu ne verras pas qui a tiré qui</strong>.</p>

<form method="post" action="<?= url('/admin/stars') ?>" class="card" data-confirm="Lancer le tirage et envoyer les e-mails aux participants sélectionnés ?">
  <?= csrf_field() ?>
  <div class="head">
    <h2>Qui participe ?</h2>
    <p class="muted star-count" aria-live="polite"><strong data-star-count>0</strong> sélectionné(s)</p>
  </div>
  <div class="filters">
    <?php foreach ($families as $f): ?>
      <button type="button" class="chip" data-select-family="<?= $f['id'] ?>">Toute la <?= e($f['name']) ?></button>
    <?php endforeach ?>
    <button type="button" class="chip" data-select-family="none">Tout décocher</button>
  </div>
  <ul class="plain star-pick">
    <?php foreach ($eligible as $u): $fams = $familiesOf[$u['id']] ?? []; ?>
    <li>
      <label class="check">
        <input type="checkbox" name="people[]" value="<?= $u['id'] ?>" data-fams="<?= e(implode(' ', array_keys($fams))) ?>">
        <span class="avatar mini av-<?= $u['id'] % 6 ?>" aria-hidden="true"><?= e(mb_strtoupper(mb_substr($u['name'], 0, 1))) ?></span>
        <span><strong><?= e($u['name']) ?></strong><?= $u['id'] === $me['id'] ? ' <span class="muted">(toi)</span>' : '' ?>
          <?php foreach ($fams as $fam): ?><span class="tag"><?= e($fam) ?></span><?php endforeach ?></span>
      </label>
    </li>
    <?php endforeach ?>
  </ul>
  <p class="muted">Seuls les adultes avec une adresse e-mail peuvent participer. Il faut au moins <?= STAR_MIN ?> personnes.
    Si ta star est d'une autre famille, tu pourras quand même voir sa liste.</p>
  <button class="btn primary" data-star-submit disabled>🌟 Lancer le tirage</button>
</form>

<?php else: ?>
<?php $seen = count(array_filter($participants, fn ($p) => $p['revealed_at'])); ?>
<section class="card">
  <h2>Tirage effectué le <?= date('d/m/Y à H:i', strtotime($draw['created_at'])) ?></h2>
  <p class="muted"><?= count($participants) ?> participants · <?= $seen ?> ont déjà découvert leur star. Les attributions restent secrètes, même pour toi.</p>
  <ul class="plain member-list">
    <?php foreach ($participants as $p): ?>
    <li class="member">
      <span class="avatar av-<?= $p['id'] % 6 ?>" aria-hidden="true"><?= e(mb_strtoupper(mb_substr($p['name'], 0, 1))) ?></span>
      <div class="member-main">
        <p class="member-name"><strong><?= e($p['name']) ?></strong>
          <?php if ($p['revealed_at']): ?><span class="tag free">Star découverte le <?= date('d/m', strtotime($p['revealed_at'])) ?></span>
          <?php elseif ($p['mailed_at']): ?><span class="tag warn">Pas encore découverte</span>
          <?php else: ?><span class="tag prio-1">E-mail non parti</span><?php endif ?></p>
        <p class="muted"><?= e($p['email']) ?><?= $p['mailed_at'] ? ' · e-mail du ' . date('d/m à H:i', strtotime($p['mailed_at'])) : '' ?></p>
      </div>
      <?php if (!$p['revealed_at']): ?>
      <div class="member-actions">
        <form method="post" action="<?= url('/admin/stars/' . $p['id'] . '/renvoyer') ?>"><?= csrf_field() ?>
          <button class="btn small">Renvoyer l'e-mail</button></form>
      </div>
      <?php endif ?>
    </li>
    <?php endforeach ?>
  </ul>
  <form method="post" action="<?= url('/admin/stars/annuler') ?>" class="danger-zone"
        data-confirm="Annuler le tirage ? Toutes les attributions seront effacées, y compris celles déjà découvertes."><?= csrf_field() ?>
    <button class="link">Annuler le tirage</button>
  </form>
</section>
<?php endif ?>
