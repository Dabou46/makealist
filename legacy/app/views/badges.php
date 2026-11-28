<?php
$title = 'Mes succès';
$game = game_state($me, $event);
$badges = game_badges();
$visible = array_filter(
    $badges,
    fn ($code) => !in_array($code, GAME_SECRETS, true) && ($code !== 'parent_lutin' || $hasKids || in_array($code, $game['have'], true)),
    ARRAY_FILTER_USE_KEY
);
$secretsFound = count(array_intersect(GAME_SECRETS, $game['have']));
?>
<section class="hero level-hero">
  <p class="hero-kicker">Niveau <?= $game['level'] ?></p>
  <h1><?= e($game['title']) ?></h1>
  <div class="xp" role="img" aria-label="<?= $game['points'] ?> points"><span class="xp-fill w-<?= (int) round($game['percent'] / 5) * 5 ?>"></span></div>
  <p class="hero-text">
    <strong><?= $game['points'] ?> points</strong>
    <?php if ($game['next'] !== null): ?> · encore <?= $game['next'] - $game['points'] ?> pour devenir « <?= e($game['nextTitle']) ?> »
    <?php else: ?> · le sommet du pôle Nord, rien que ça.<?php endif ?>
  </p>
</section>

<p class="hint">Ces succès ne sont visibles que par toi : personne ne peut deviner ce que tu as réservé en regardant ton niveau.</p>

<div class="badges">
<?php foreach ($visible as $code => [$icon, $name, $how, $points]): $got = in_array($code, $game['have'], true); ?>
  <div class="badge<?= $got ? ' is-on' : '' ?>">
    <span class="badge-icon" aria-hidden="true"><?= $icon ?></span>
    <span class="badge-main">
      <strong><?= e($name) ?></strong>
      <span class="muted"><?= e($how) ?></span>
    </span>
    <span class="badge-pts"><?= $got ? '✓' : '+' . $points ?></span>
  </div>
<?php endforeach ?>
</div>

<h2 class="section-title">Secrets</h2>
<div class="badges">
<?php foreach (GAME_SECRETS as $code): [$icon, $name, $how, $points] = $badges[$code]; $got = in_array($code, $game['have'], true); ?>
  <div class="badge<?= $got ? ' is-on' : ' is-secret' ?>">
    <span class="badge-icon" aria-hidden="true"><?= $got ? $icon : '?' ?></span>
    <span class="badge-main">
      <strong><?= $got ? e($name) : 'Secret à dénicher' ?></strong>
      <span class="muted"><?= $got ? e($how) : 'Fouille un peu, clique, tape des mots au hasard…' ?></span>
    </span>
    <span class="badge-pts"><?= $got ? '✓' : '+' . $points ?></span>
  </div>
<?php endforeach ?>
</div>
<p class="muted center"><?= $secretsFound ?> secret<?= $secretsFound > 1 ? 's' : '' ?> trouvé<?= $secretsFound > 1 ? 's' : '' ?> sur <?= count(GAME_SECRETS) ?>.</p>
