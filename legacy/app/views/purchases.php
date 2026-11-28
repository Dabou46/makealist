<?php $title = 'Mes achats'; ?>
<h1>Mes achats</h1>

<?php if (!$byOwner): ?>
  <p class="card empty">Ta hotte est encore vide. <a href="<?= url('/') ?>">Va jeter un œil aux listes</a>, les meilleures idées partent vite.</p>
<?php else: ?>
  <p class="totals">
    <span>Budget prévu <strong><?= eur($total) ?: '0 €' ?></strong></span>
    <span>Déjà acheté <strong><?= eur($bought) ?: '0 €' ?></strong></span>
  </p>

  <?php foreach ($byOwner as $ownerName => $rows): ?>
  <section class="card">
    <h2>Pour <?= e($ownerName) ?></h2>
    <ul class="plain buys">
      <?php foreach ($rows as $r): ?>
      <li class="<?= $r['deleted_at'] ? 'is-gone' : '' ?><?= $r['purchased'] ? ' is-bought' : '' ?>">
        <div class="buy-main">
          <a href="<?= url('/liste/' . $r['owner_id'] . '#envie-' . $r['item_id']) ?>"><?= e($r['title']) ?></a>
          <span class="muted">
            <?= $r['kind'] === 'part' ? 'Cadeau commun' . ($r['group_closed'] ? ' (complet)' : ' (en cours)') . ' · ma part ' : '' ?>
            <?= $r['cost'] !== null ? eur($r['cost']) : 'prix non précisé' ?>
            <?= $r['shop'] ? ' · ' . e($r['shop']) : '' ?>
            <?php if ($r['url']): ?> · <a href="<?= e($r['url']) ?>" target="_blank" rel="noopener noreferrer">article</a><?php endif ?>
          </span>
          <?php if ($r['deleted_at']): ?><span class="tag warn">Retirée de la liste par son auteur</span>
          <?php elseif ($r['list_hidden']): ?><span class="tag warn">Liste masquée pour le moment — ta réservation est conservée</span><?php endif ?>
        </div>
        <?php if (!$readOnly): ?>
        <div class="inline-forms">
          <?php if (!$r['deleted_at']): ?>
          <form method="post" action="<?= url('/reservation/' . $r['res_id'] . '/achete') ?>"><?= csrf_field() ?>
            <button class="btn small"><?= $r['purchased'] ? 'Acheté ✓' : "Marquer acheté" ?></button></form>
          <?php endif ?>
          <form method="post" action="<?= url('/envie/' . $r['item_id'] . '/liberer') ?>" data-confirm="Libérer cette réservation ?"><?= csrf_field() ?>
            <input type="hidden" name="back" value="achats">
            <button class="btn small">Libérer</button></form>
        </div>
        <?php endif ?>
      </li>
      <?php endforeach ?>
    </ul>
  </section>
  <?php endforeach ?>
<?php endif ?>
