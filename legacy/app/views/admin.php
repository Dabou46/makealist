<?php $title = 'Gestion'; ?>
<h1>Gestion</h1>

<?php require __DIR__ . "/admin_members.php"; ?>

<section class="card">
  <h2>Familles</h2>
  <?php foreach ($families as $f): ?>
    <form method="post" action="<?= url('/admin/famille') ?>" class="inline-forms"><?= csrf_field() ?>
      <input type="hidden" name="id" value="<?= $f['id'] ?>">
      <input name="name" value="<?= e($f['name']) ?>" maxlength="80" required aria-label="Nom de la famille">
      <button class="btn small">Renommer</button>
    </form>
  <?php endforeach ?>
  <form method="post" action="<?= url('/admin/famille') ?>" class="inline-forms"><?= csrf_field() ?>
    <input name="name" maxlength="80" required placeholder="Nouvelle famille" aria-label="Nom de la nouvelle famille">
    <button class="btn small">Ajouter</button>
  </form>
</section>

<section class="card">
  <h2>Éditions</h2>
  <ul class="plain members">
    <?php foreach ($events as $ev): ?>
    <li>
      <div><strong><?= e($ev['name']) ?></strong> <span class="muted"><?= date_fr($ev['event_date']) ?></span>
        <?php if ($ev['archived']): ?><span class="tag">archivée</span><?php endif ?></div>
      <form method="post" action="<?= url('/admin/edition/' . $ev['id'] . '/archiver') ?>"><?= csrf_field() ?>
        <button class="btn small"><?= $ev['archived'] ? 'Rouvrir' : 'Archiver' ?></button></form>
    </li>
    <?php endforeach ?>
  </ul>
  <p class="muted">Une édition archivée reste consultable mais n'est plus modifiable.</p>
  <form method="post" action="<?= url('/admin/edition') ?>" class="inline-forms"><?= csrf_field() ?>
    <input name="name" maxlength="80" required placeholder="ex. Noël <?= date('Y') + 1 ?>" aria-label="Nom de l'édition">
    <input type="date" name="date" required aria-label="Date">
    <button class="btn small">Créer l'édition</button>
  </form>
</section>

<?php if (has_perm($me, 'see_leaderboard')): ?>
<section class="card">
  <div class="head">
    <h2>Classement des lutins 🏆</h2>
    <a class="btn" href="<?= url('/admin/classement') ?>">Voir le classement</a>
  </div>
  <p class="muted">Ta vue privée : les points et succès de chacun au jeu des lutins.</p>
</section>
<?php endif ?>

<?php if (has_perm($me, 'see_reservations')): ?>
<section class="card">
  <div class="head">
    <h2>Qui offre quoi 🤫</h2>
    <a class="btn" href="<?= url('/admin/reservations') ?>">Voir les réservations</a>
  </div>
  <p class="muted">Ta vue privée : qui a réservé quel cadeau sur chaque liste, sauf la tienne.</p>
</section>
<?php endif ?>

<section class="card">
  <div class="head">
    <h2>Tirage des stars 🌟</h2>
    <a class="btn" href="<?= url('/admin/stars') ?>"><?= star_draw($event) ? 'Voir le suivi' : 'Organiser le tirage' ?></a>
  </div>
  <p class="muted">Chaque participant reçoit au hasard une « star » pour qui il prévoit un plus beau cadeau. Les attributions restent secrètes, même pour toi.</p>
</section>

<?php if (advent_exists($event)): ?>
<section class="card">
  <div class="head">
    <h2>Calendrier de l'avent</h2>
    <a class="btn" href="<?= url('/admin/avent') ?>">Remplir les cases</a>
  </div>
  <p class="muted">24 cases du 1er au 24 décembre, avec un petit mot dans chacune. Tu peux y glisser des photos de famille et des messages.</p>
</section>
<?php endif ?>

<section class="card">
  <h2>Rappels</h2>
  <?php if ($emptyCount): ?>
    <p><?= $emptyCount ?> personne<?= $emptyCount > 1 ? 's ont' : ' a' ?> encore une liste vide (la sienne ou celle d'un enfant).</p>
    <form method="post" action="<?= url('/admin/rappel') ?>" data-confirm="Envoyer un e-mail de rappel maintenant ?"><?= csrf_field() ?>
      <button class="btn">Envoyer un rappel par e-mail</button></form>
  <?php else: ?>
    <p>Toutes les listes sont commencées.</p>
  <?php endif ?>
</section>
