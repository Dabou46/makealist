<?php
// Les membres sont rangés par ce qu'il reste à faire pour eux.
$groups = [
    'todo'    => ['À inviter', "Ils n'ont pas encore reçu leur invitation.", []],
    'pending' => ['Invités, pas encore venus', "L'invitation est partie, mais ils ne se sont pas connectés.", []],
    'active'  => ['Connectés', 'Ils sont déjà venus sur le site.', []],
    'child'   => ['Enfants', 'Pas de compte : leur liste est gérée par un adulte.', []],
];
foreach ($members as $m) {
    $key = $m['is_child'] ? 'child' : ($m['last_login_at'] ? 'active' : (isset($invites[$m['id']]) ? 'pending' : 'todo'));
    $groups[$key][2][] = $m;
}
$toInvite = count(array_filter($groups['todo'][2], fn ($m) => !empty($familiesOf[$m['id']])));
$short = fn (string $date): string => date('d/m', strtotime($date)) . ' à ' . date('H:i', strtotime($date));
?>
<section class="card">
  <div class="head">
    <h2>Membres</h2>
    <a class="btn primary" href="<?= url('/admin/membre/nouveau') ?>">Ajouter un membre</a>
  </div>
  <p class="member-counts">
    <span><strong><?= count($members) ?></strong> membres</span>
    <span class="st-active"><strong><?= count($groups['active'][2]) ?></strong> connectés</span>
    <span class="st-pending"><strong><?= count($groups['pending'][2]) ?></strong> en attente</span>
    <span class="st-todo"><strong><?= count($groups['todo'][2]) ?></strong> à inviter</span>
  </p>

  <?php foreach ($groups as $key => [$label, $help, $list]): if (!$list) continue; ?>
  <div class="member-group">
    <div class="member-group-head">
      <div>
        <h3><span class="status-dot st-<?= $key ?>" aria-hidden="true"></span><?= e($label) ?> <span class="muted">· <?= count($list) ?></span></h3>
        <p class="muted"><?= e($help) ?></p>
      </div>
      <?php if ($key === 'todo' && $toInvite > 1): ?>
      <form method="post" action="<?= url('/admin/inviter-tous') ?>"
            data-confirm="Envoyer le mail d'invitation à <?= $toInvite ?> personnes ?"><?= csrf_field() ?>
        <button class="btn small">Inviter les <?= $toInvite ?></button></form>
      <?php endif ?>
    </div>

    <ul class="plain member-list">
    <?php foreach ($list as $m):
        $inv = $invites[$m['id']] ?? null;
        $fams = $familiesOf[$m['id']] ?? [];
        $base = url('/admin/membre/' . $m['id']);
        $confirm = "Envoyer le mail d'invitation à " . $m['name'] . ' (' . $m['email'] . ') ?';
    ?>
      <li class="member">
        <span class="avatar av-<?= $m['id'] % 6 ?>" aria-hidden="true"><?= e(mb_strtoupper(mb_substr($m['name'], 0, 1))) ?></span>
        <div class="member-main">
          <p class="member-name"><strong><?= e($m['name']) ?></strong>
            <?php if ($m['is_admin']): ?><span class="tag">gestion</span><?php endif ?>
            <?php foreach ($fams as $fam): ?><span class="tag"><?= e($fam) ?></span><?php endforeach ?>
            <?php if (!$fams): ?><span class="tag warn">aucune famille</span><?php endif ?>
          </p>
          <p class="muted member-info">
            <?php if ($m['email']): ?><span><?= e($m['email']) ?></span><?php endif ?>
            <?php if ($key === 'active'): ?>
              <span>Dernière visite le <?= $short($m['last_login_at']) ?></span>
            <?php elseif ($key === 'pending'): ?>
              <span>Invité le <?= $short($inv['last']) ?><?= $inv['count'] > 1 ? ' · ' . $inv['count'] . ' envois' : '' ?></span>
            <?php endif ?>
          </p>
        </div>

        <div class="member-actions">
          <?php if ($key === 'child' || !$fams): ?>
            <a class="btn small" href="<?= $base ?>">Modifier</a>
          <?php elseif ($key === 'todo' || $key === 'pending'): ?>
            <form method="post" action="<?= $base ?>/inviter" data-confirm="<?= e($confirm) ?>"><?= csrf_field() ?>
              <button class="btn small<?= $key === 'todo' ? ' primary' : '' ?>"><?= $key === 'todo' ? 'Inviter' : 'Relancer' ?></button></form>
          <?php endif ?>

          <?php if ($key !== 'child'): ?>
          <details class="menu">
            <summary class="btn small" aria-label="Autres actions pour <?= e($m['name']) ?>">Plus</summary>
            <div class="menu-list">
              <?php if ($fams): ?>
                <a href="<?= $base ?>">Modifier la fiche</a>
                <a href="<?= $base ?>/invitation">Voir le mail d'invitation</a>
                <?php if ($key === 'active'): ?>
                <form method="post" action="<?= $base ?>/inviter" data-confirm="<?= e($confirm) ?>"><?= csrf_field() ?>
                  <button>Renvoyer l'invitation</button></form>
                <?php endif ?>
              <?php endif ?>
              <form method="post" action="<?= $base ?>/lien"><?= csrf_field() ?>
                <button>Créer un lien de connexion<small>À transmettre toi-même si l'e-mail n'arrive pas</small></button></form>
              <?php if ($inv && $key === 'active'): ?><p>Invité le <?= $short($inv['last']) ?><?= $inv['count'] > 1 ? ' · ' . $inv['count'] . ' envois' : '' ?></p><?php endif ?>
            </div>
          </details>
          <?php endif ?>
        </div>
      </li>
    <?php endforeach ?>
    </ul>
  </div>
  <?php endforeach ?>
</section>
