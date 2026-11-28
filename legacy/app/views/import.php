<?php $title = "Reprendre d'une autre édition"; ?>
<section class="card narrow">
  <h1><?= e($title) ?></h1>
  <?php if (!$past): ?>
    <p>Aucune envie dans les éditions précédentes.</p>
    <p><a class="btn" href="<?= url('/liste/' . $owner['id']) ?>">Retour</a></p>
  <?php else: ?>
  <p class="muted">Coche les envies à recopier dans la liste actuelle. On ne te dit pas lesquelles ont été offertes : à toi de décocher ce que tu as reçu.</p>
  <form method="post" action="<?= url('/liste/' . $owner['id'] . '/reprendre') ?>" class="form">
    <?= csrf_field() ?>
    <?php foreach ($past as $p): ?>
      <label class="check"><input type="checkbox" name="items[]" value="<?= $p['id'] ?>">
        <span><?= e($p['title']) ?> <span class="muted"><?= e($p['event_name']) ?><?= $p['price'] !== null ? ' · ' . eur($p['price']) : '' ?></span></span></label>
    <?php endforeach ?>
    <div class="inline-forms">
      <button class="btn primary">Reprendre la sélection</button>
      <a class="btn" href="<?= url('/liste/' . $owner['id']) ?>">Annuler</a>
    </div>
  </form>
  <?php endif ?>
</section>
