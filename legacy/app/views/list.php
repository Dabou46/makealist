<?php
$title = $isSelf ? 'Ma liste' : 'Liste de ' . $owner['name'];
$showRes = !$isSelf;
?>
<div class="list-head">
  <span class="avatar big av-<?= $owner['id'] % 6 ?>" aria-hidden="true"><?= e(mb_strtoupper(mb_substr($owner['name'], 0, 1))) ?></span>
  <h1><?= e($title) ?></h1>
  <?php if (!$readOnly): ?>
  <div class="head-actions">
    <?php if ($canManage): ?>
      <a class="btn primary" href="<?= url('/envie/nouvelle?pour=' . $owner['id']) ?>">Ajouter une envie</a>
      <?php if ($hasPast): ?><a class="btn" href="<?= url('/liste/' . $owner['id'] . '/reprendre') ?>">Reprendre d'une autre édition</a><?php endif ?>
    <?php else: ?>
      <a class="btn" href="<?= url('/envie/nouvelle?pour=' . $owner['id']) ?>">Suggérer une idée secrète</a>
      <button type="button" class="btn" data-dialog="dlg-write"><?= icon('chat') ?> Écrire à <?= e($owner['name']) ?></button>
    <?php endif ?>
  </div>
  <?php endif ?>
</div>

<?php $publishUrl = url('/liste/' . $owner['id'] . '/publier'); ?>
<?php if ($canManage && !$readOnly): ?>
  <?php if (!$published): ?>
  <div class="pub pub-draft">
    <div>
      <p class="pub-title"><span class="status-dot st-pending" aria-hidden="true"></span>Brouillon — personne ne voit cette liste</p>
      <p><?= $items
          ? "Prends ton temps pour la compléter. Quand elle est prête, publie-la : la famille pourra alors la découvrir. Tu pourras toujours la compléter ensuite."
          : "Ajoute tes envies tranquillement : rien n'est visible tant que tu n'as pas publié la liste." ?></p>
    </div>
    <?php if ($items): ?>
    <form method="post" action="<?= $publishUrl ?>" class="pub-form"><?= csrf_field() ?><input type="hidden" name="state" value="1">
      <button class="btn primary">Publier <?= $isSelf ? 'ma' : 'la' ?> liste</button>
      <?php if (!$announced): ?>
      <label class="check"><input type="checkbox" name="notify" value="1" checked> Prévenir la famille par e-mail</label>
      <?php endif ?>
    </form>
    <?php endif ?>
  </div>
  <?php else: ?>
  <div class="pub pub-live">
    <p class="pub-title"><span class="status-dot st-active" aria-hidden="true"></span>Liste publiée — visible par la famille<span class="pub-note">Tu peux continuer à l'enrichir : chaque ajout apparaît aussitôt.</span></p>
    <form method="post" action="<?= $publishUrl ?>"
          data-confirm="Masquer la liste ? Plus personne ne la verra jusqu'à ce que tu la republies. Les réservations déjà faites sont conservées."><?= csrf_field() ?>
      <input type="hidden" name="state" value="0"><button class="link">Masquer temporairement</button></form>
  </div>
  <?php endif ?>
<?php endif ?>

<?php $myStar = !$isSelf ? my_star($me['id'], current_event()) : null; if ($myStar && $myStar['revealed_at'] && $myStar['id'] === $owner['id']): ?>
  <p class="star-hint">🌟 <strong><?= e($owner['name']) ?> est ta star cette année</strong> : prévois un plus beau cadeau sur cette liste. Chut, c'est un secret !</p>
<?php endif ?>
<?php if ($isSelf): ?>
  <p class="hint">Tu ne vois pas ce qui est réservé sur ta propre liste : la surprise reste entière.</p>
<?php elseif ($canManage): ?>
  <p class="hint">Tu gères cette liste pour <?= e($owner['name']) ?> : tu peux y ajouter des envies et tu vois les réservations.</p>
<?php elseif (!$published): ?>
  <p class="hint"><?= e($owner['name']) ?> prépare encore sa liste : elle apparaîtra ici dès sa publication.
    <?= $items ? "En attendant, voici les idées secrètes déjà glissées par la famille." : '' ?></p>
<?php endif ?>

<?php if (!$items && ($canManage || $published)): ?>
  <p class="card empty"><?= $isSelf
      ? "Ta liste est vide pour l'instant. Le Père Noël n'est pas devin : donne-lui quelques pistes !"
      : e($owner['name']) . " n'a pas encore ajouté d'envie. Un petit rappel au détour d'un repas ?" ?></p>
<?php endif ?>

<?php
$freeCount = $showRes ? count(array_filter($items, fn ($i) => in_array($i['status'], ['free', 'group_open'], true))) : 0;
if ($showRes && count($items) > 3 && $freeCount && $freeCount < count($items)): ?>
<div class="filters" role="group" aria-label="Filtrer les envies">
  <button type="button" class="chip is-on" data-items="all">Toutes · <?= count($items) ?></button>
  <button type="button" class="chip" data-items="free">Encore libres · <?= $freeCount ?></button>
</div>
<?php endif ?>

<div class="items">
<?php foreach ($items as $it) { require __DIR__ . "/_item.php"; } ?>
</div>

<?php if (!$readOnly && !$canManage): ?>
<dialog class="dialog" id="dlg-write" aria-labelledby="dlg-write-t">
  <form method="post" action="<?= url('/messages') ?>" class="form"><?= csrf_field() ?>
    <input type="hidden" name="to" value="<?= $owner['id'] ?>">
    <p class="hero-kicker">Message</p>
    <h2 id="dlg-write-t">Écrire à <?= e($owner['name']) ?></h2>
    <p class="muted"><?= $owner['is_child']
        ? "Ce sont les parents de " . e($owner['name']) . " qui liront ton message et te répondront."
        : 'Une question générale, une idée à vérifier, un petit mot… La conversation reste entre vous deux.' ?></p>
    <label>Ton message
      <textarea name="body" rows="4" maxlength="2000" required placeholder="ex. Tu préfères les livres papier ou une liseuse ?"></textarea></label>
    <label class="check sign-check"><input type="checkbox" name="sign"><span>Signer avec mon prénom<small>Sinon, tu restes « <?= ANONYMOUS_NAME ?> ».</small></span></label>
    <div class="dialog-actions">
      <button type="button" class="btn" data-close>Annuler</button>
      <button class="btn primary">Envoyer</button>
    </div>
  </form>
</dialog>
<?php endif ?>
