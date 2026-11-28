<?php
$title = 'Classement des lutins';
$medals = [1 => '🥇', 2 => '🥈', 3 => '🥉'];
$max = max(1, ...array_column($rows, 'points'));
$podium = array_slice($rows, 0, 3);
?>
<div class="head">
  <h1>Classement des lutins</h1>
  <a class="btn" href="<?= url('/admin') ?>">Retour à la gestion</a>
</div>
<p class="hint">🤫 Vue réservée à toi. Les points viennent des succès débloqués : ils se mettent à jour à chaque visite de chacun sur le site.</p>

<?php if ($rows && $rows[0]['points'] > 0): ?>
<div class="podium">
  <?php foreach ([1, 0, 2] as $slot): if (!isset($podium[$slot])) continue; $p = $podium[$slot]; ?>
  <div class="podium-step step-<?= $slot + 1 ?>">
    <span class="podium-medal" aria-hidden="true"><?= $medals[$p['rank']] ?? '' ?></span>
    <span class="avatar big av-<?= $p['user']['id'] % 6 ?>" aria-hidden="true"><?= e(mb_strtoupper(mb_substr($p['user']['name'], 0, 1))) ?></span>
    <strong><?= e($p['user']['name']) ?></strong>
    <span class="muted"><?= $p['points'] ?> pts</span>
    <span class="podium-block"><?= $p['rank'] ?></span>
  </div>
  <?php endforeach ?>
</div>
<?php endif ?>

<ol class="plain ranking">
  <?php foreach ($rows as $r): $u = $r['user']; $pct = (int) round($r['points'] / $max * 20) * 5; ?>
  <li class="rank-row<?= $u['id'] === $me['id'] ? ' is-me' : '' ?>">
    <span class="rank-pos"><?= $medals[$r['rank']] ?? $r['rank'] ?></span>
    <span class="avatar av-<?= $u['id'] % 6 ?>" aria-hidden="true"><?= e(mb_strtoupper(mb_substr($u['name'], 0, 1))) ?></span>
    <div class="rank-main">
      <p class="rank-name"><strong><?= e($u['name']) ?></strong><?= $u['id'] === $me['id'] ? ' <span class="muted">(toi)</span>' : '' ?>
        <span class="tag">Niv. <?= $r['level'] ?> · <?= e($r['title']) ?></span></p>
      <div class="xp rank-bar"><span class="xp-fill w-<?= $pct ?>"></span></div>
      <p class="rank-badges">
        <?php if (!$r['have']): ?><span class="muted">Aucun succès pour l'instant</span><?php endif ?>
        <?php foreach ($r['have'] as $code): ?><span title="<?= e($badges[$code][1]) ?>"><?= $badges[$code][0] ?></span><?php endforeach ?>
      </p>
    </div>
    <span class="rank-points"><strong><?= $r['points'] ?></strong><small>points</small></span>
  </li>
  <?php endforeach ?>
</ol>
