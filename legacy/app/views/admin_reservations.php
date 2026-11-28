<?php
$title = 'Qui offre quoi';
$statusLabel = ['free' => 'Libre', 'taken' => 'Réservé', 'group_open' => 'Commun en cours', 'group_closed' => 'Commun complet'];
$initial = fn (string $name): string => e(mb_strtoupper(mb_substr($name, 0, 1)));
?>
<div class="head">
  <h1>Qui offre quoi</h1>
  <a class="btn" href="<?= url('/admin') ?>">Retour à la gestion</a>
</div>
<p class="hint">🤫 Vue réservée à toi. <strong>Ta propre liste n'y figure pas</strong>, ni les idées secrètes glissées pour toi : ta surprise reste entière.
  Les autres membres ne savent pas que cette vue existe.</p>

<p class="member-counts">
  <span><strong><?= count($lists) ?></strong> listes</span>
  <span><strong><?= $total ?></strong> envies</span>
  <span class="st-active"><strong><?= $reserved ?></strong> réservées</span>
  <span class="st-todo"><strong><?= $total - $reserved ?></strong> encore libres</span>
</p>

<div class="filters" role="group" aria-label="Choisir la vue">
  <button type="button" class="chip is-on" data-view="lists">Par liste</button>
  <button type="button" class="chip" data-view="givers">Par personne qui offre</button>
</div>

<div data-view-panel="lists">
<?php if (!$lists): ?><p class="card empty">Aucune envie sur les autres listes pour l'instant.</p><?php endif ?>
<?php foreach ($lists as $l): ?>
  <section class="card ov-list">
    <div class="ov-head">
      <span class="avatar av-<?= $l['id'] % 6 ?>" aria-hidden="true"><?= $initial($l['name']) ?></span>
      <div>
        <h2><?= e($l['name']) ?></h2>
        <?php if ($l['published']): ?>
        <p class="muted"><?= count($l['items']) ?> envie<?= count($l['items']) > 1 ? 's' : '' ?> · <?= $l['free'] ? $l['free'] . ' encore libre' . ($l['free'] > 1 ? 's' : '') : 'tout est réservé' ?></p>
        <?php else: ?>
        <p class="muted">Liste pas encore publiée : son contenu reste privé<?= $l['items'] ? ', seules les envies déjà réservées apparaissent' : '' ?>.</p>
        <?php endif ?>
      </div>
      <span class="state state-<?= $l['published'] ? 'live' : 'draft' ?>"><?= $l['published'] ? 'Publiée' : 'Brouillon' ?></span>
    </div>
    <ul class="plain ov-items">
      <?php foreach ($l['items'] as $it): ?>
      <li class="ov-item st-<?= $it['status'] ?>">
        <div class="ov-item-main">
          <strong><?= e($it['title']) ?></strong>
          <span class="muted"><?= $it['price'] !== null ? eur($it['price']) : 'prix non précisé' ?>
            <?= $it['is_secret'] ? ' · idée secrète de ' . e($it['creator_name']) : '' ?></span>
        </div>
        <div class="ov-who">
          <?php if (!$it['res']): ?>
            <span class="badge-status bs-free">Libre</span>
          <?php else: ?>
            <?php foreach ($it['res'] as $r): ?>
              <span class="ov-giver"><span class="avatar mini av-<?= $r['user_id'] % 6 ?>" aria-hidden="true"><?= $initial($r['name']) ?></span>
                <?= e($r['name']) ?><?= $r['kind'] === 'part' && $r['amount'] !== null ? ' · ' . eur($r['amount']) : '' ?><?= $r['purchased'] ? ' <span class="ov-bought" title="Acheté">✓</span>' : '' ?></span>
            <?php endforeach ?>
            <?php if (str_starts_with($it['status'], 'group')): ?><span class="muted ov-group"><?= $statusLabel[$it['status']] ?></span><?php endif ?>
          <?php endif ?>
        </div>
      </li>
      <?php endforeach ?>
    </ul>
  </section>
<?php endforeach ?>
</div>

<div data-view-panel="givers" hidden>
<?php if (!$givers): ?><p class="card empty">Personne n'a encore rien réservé (hors ta liste).</p><?php endif ?>
<?php foreach ($givers as $gid => $g): ?>
  <section class="card ov-list">
    <div class="ov-head">
      <span class="avatar av-<?= $gid % 6 ?>" aria-hidden="true"><?= $initial($g['name']) ?></span>
      <div>
        <h2><?= $gid === $me['id'] ? 'Toi' : e($g['name']) ?></h2>
        <p class="muted"><?= count($g['rows']) ?> cadeau<?= count($g['rows']) > 1 ? 'x' : '' ?> · <?= $g['bought'] ?> acheté<?= $g['bought'] > 1 ? 's' : '' ?></p>
      </div>
      <strong class="ov-total"><?= eur($g['total']) ?: '0 €' ?></strong>
    </div>
    <ul class="plain ov-items">
      <?php foreach ($g['rows'] as $row): $it = $row['item']; $r = $row['res']; ?>
      <li class="ov-item">
        <div class="ov-item-main">
          <strong><?= e($it['title']) ?></strong>
          <span class="muted">pour <?= e($it['owner_name']) ?><?= $r['kind'] === 'part' ? ' · cadeau commun' : '' ?></span>
        </div>
        <div class="ov-who">
          <span><?= $row['cost'] !== null ? eur($row['cost']) : '—' ?></span>
          <?= $r['purchased'] ? '<span class="badge-status bs-mine">✓ Acheté</span>' : '<span class="badge-status bs-taken">À acheter</span>' ?>
        </div>
      </li>
      <?php endforeach ?>
    </ul>
  </section>
<?php endforeach ?>
<p class="muted">Seules les réservations faites sur les autres listes sont comptées : ce qui a été réservé pour toi n'apparaît pas ici.</p>
</div>
