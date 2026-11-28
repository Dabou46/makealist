<?php
$title = "Calendrier de l'avent";
$started = advent_started($event);
$left = count(array_filter(range(1, 24), fn ($d) => advent_unlocked($event, $d) && !in_array($d, $opened, true)));
?>
<div class="list-head">
  <h1>Calendrier de l'avent</h1>
</div>
<p class="hint">
  <?php if (!$started): ?>
    Les cases s'ouvriront une à une à partir du <?= date_fr(advent_door_date($event, 1)) ?>. Patience, petit lutin !
  <?php elseif ($left): ?>
    <?= $left > 1 ? "$left cases t'attendent" : "Une case t'attend" ?>. Dans chacune : un petit mot, et parfois une surprise de la famille.
  <?php elseif (count($opened) === 24): ?>
    Les 24 cases sont ouvertes. Joyeux Noël !
  <?php else: ?>
    Tu es à jour : la prochaine case s'ouvre demain. <?= count($opened) ?> sur 24, ça avance !
  <?php endif ?>
</p>

<div class="advent">
<?php foreach (ADVENT_ORDER as $i => $day):
    $isOpen = in_array($day, $opened, true);
    $can = advent_unlocked($event, $day);
    $class = 'door tone-' . ($i % 4) . ($isOpen ? ' is-open' : ($can ? ' is-ready' : ' is-locked')) . ($day === $today ? ' is-today' : '');
?>
  <?php if ($isOpen): ?>
    <a class="<?= $class ?>" href="<?= url('/avent/' . $day) ?>" aria-label="Case <?= $day ?>, déjà ouverte">
      <span class="door-num"><?= $day ?></span><span class="door-state">ouverte</span></a>
  <?php elseif ($can): ?>
    <form method="post" action="<?= url('/avent/' . $day . '/ouvrir') ?>"><?= csrf_field() ?>
      <button class="<?= $class ?>" aria-label="Ouvrir la case <?= $day ?>">
        <span class="door-num"><?= $day ?></span><span class="door-state"><?= $day === $today ? "aujourd'hui" : 'à ouvrir' ?></span></button></form>
  <?php else: ?>
    <span class="<?= $class ?>" aria-label="Case <?= $day ?>, pas encore disponible"><span class="door-num"><?= $day ?></span></span>
  <?php endif ?>
<?php endforeach ?>
</div>

<?php if ($me['is_admin']): ?>
  <p class="center"><a class="btn" href="<?= url('/admin/avent') ?>">Ajouter des photos et des messages</a></p>
<?php endif ?>
