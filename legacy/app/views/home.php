<?php
$title = 'Accueil';
$hideEvent = true;
$mine = $people[$me['id']];
$others = array_filter($people, fn ($p) => $p['id'] !== $me['id']);
// Les enfants dont on gère la liste ont leur propre section, juste sous « Ma liste ».
$kids = array_filter($people, fn ($p) => $p['id'] !== $me['id'] && $p['manage'] && $p['is_child']);
$familyPeople = array_filter($people, fn ($p) => $p['id'] !== $me['id'] && !isset($kids[$p['id']]));
$freeTotal = array_sum(array_column($others, 'free'));
$othersItems = array_sum(array_column($others, 'count'));
$othersEmpty = count(array_filter($others, fn ($p) => !$p['published'] || $p['count'] === 0));
$days = $event ? days_until($event['event_date']) : 0;
$arm = 'M0-34V34M0-22l-7-7M0-22l7-7M0 22l-7 7M0 22l7 7';
$game = $event ? game_state($me, $event) : null;
$ready = count(array_filter($people, fn ($p) => $p['published'] && $p['count'] > 0));
$sleigh = (int) round($ready / count($people) * 20) * 5;
$sleighText = match (true) {
    $ready === 0               => "Le traîneau est vide et les rennes s'ennuient. Qui se lance ?",
    $ready === count($people)  => 'Toutes les listes sont là : le traîneau est prêt à décoller !',
    $sleigh < 50               => 'Le traîneau commence à se remplir.',
    default                    => 'Encore quelques listes et le traîneau peut décoller.',
};
?>
<section class="hero">
  <svg class="hero-deco" viewBox="0 0 200 200" aria-hidden="true">
    <g fill="none" stroke="#b98f3e" stroke-width="1.6" stroke-linecap="round" opacity=".5" transform="translate(132 78)">
      <path d="<?= $arm ?>"/><path d="<?= $arm ?>" transform="rotate(60)"/><path d="<?= $arm ?>" transform="rotate(120)"/>
    </g>
    <g fill="none" stroke="#2f6b52" stroke-width="2.4" stroke-linecap="round" opacity=".28" transform="translate(64 44) scale(.42)">
      <path d="<?= $arm ?>"/><path d="<?= $arm ?>" transform="rotate(60)"/><path d="<?= $arm ?>" transform="rotate(120)"/>
    </g>
    <circle cx="60" cy="112" r="3" fill="#b5443b" opacity=".45"/><circle cx="170" cy="150" r="2.5" fill="#b98f3e" opacity=".5"/><circle cx="96" cy="150" r="2" fill="#2f6b52" opacity=".4"/>
  </svg>
  <?php if ($event): ?><p class="hero-kicker"><?= e($event['name']) ?><?= $event['archived'] ? ' · édition archivée' : '' ?></p><?php endif ?>
  <h1>Bonjour <?= e($me['name']) ?></h1>
  <p class="hero-text">
    <?php if (!$event): ?>
      Aucune édition n'est encore ouverte.
    <?php elseif ($event['archived']): ?>
      Cette édition est terminée : les listes restent consultables.
    <?php else: ?>
      <?php if ($days > 1): ?>Plus que <strong><?= $days ?> jours</strong> avant le <?= date_fr($event['event_date']) ?>.
      <?php elseif ($days === 1): ?>C'est <strong>demain</strong> !
      <?php elseif ($days === 0): ?>C'est <strong>aujourd'hui</strong> !<?php endif ?>
      <?php if ($freeTotal): ?>Il reste <strong><?= $freeTotal ?> envie<?= $freeTotal > 1 ? 's' : '' ?></strong> à offrir autour de toi.
      <?php elseif ($others && $othersItems === 0): ?>Les autres listes ne sont pas encore publiées : il n'y a rien à réserver pour l'instant.
      <?php elseif ($othersEmpty): ?>Tout ce qui est déjà sur les listes est réservé, mais <?= $othersEmpty > 1 ? "$othersEmpty listes ne sont pas encore publiées" : "une liste n'est pas encore publiée" ?>.
      <?php elseif ($others): ?>Toutes les envies des autres listes sont réservées.<?php endif ?>
    <?php endif ?>
  </p>
  <?php if ($game): ?>
  <a class="level" href="<?= url('/succes') ?>">
    <span class="level-badge">Niv. <?= $game['level'] ?></span>
    <span class="level-main">
      <span><strong><?= e($game['title']) ?></strong> · <?= $game['points'] ?> points</span>
      <span class="xp"><span class="xp-fill w-<?= (int) round($game['percent'] / 5) * 5 ?>"></span></span>
    </span>
    <span class="level-link">Mes succès <?= count($game['have']) ?>/<?= count(game_badges()) ?> ›</span>
  </a>
  <?php endif ?>
</section>

<?php if ($event && !$event['archived']): ?>
<p class="word"><span class="word-label">Le mot du lutin</span> <?= e(game_daily_word()) ?></p>
<?php endif ?>

<?php if ($notifications): ?>
<section class="card notice">
  <h2>À vérifier</h2>
  <ul class="plain">
    <?php foreach ($notifications as $n): ?>
      <li><?= e($n['message']) ?> <?php if ($n['link']): ?><a href="<?= url($n['link']) ?>">Voir</a><?php endif ?></li>
    <?php endforeach ?>
  </ul>
  <form method="post" action="<?= url('/notifications/lues') ?>" class="inline-forms"><?= csrf_field() ?><button class="btn small">J'ai vu</button></form>
</section>
<?php endif ?>

<?php if ($event): ?>

<?php $myStar = $event ? my_star($me['id'], $event) : null; if ($myStar): ?>
<a class="star-banner<?= $myStar['revealed_at'] ? '' : ' is-waiting' ?>" href="<?= url($myStar['revealed_at'] ? '/liste/' . $myStar['id'] : '/star') ?>">
  <span class="star-banner-icon" aria-hidden="true">🌟</span>
  <span class="star-banner-main">
    <?php if ($myStar['revealed_at']): ?>
      <span class="hero-kicker">Ta star cette année</span>
      <strong><?= e($myStar['name']) ?></strong>
      <span class="muted">Prévois-lui un plus beau cadeau… et garde le secret.</span>
    <?php else: ?>
      <span class="hero-kicker">Le tirage des stars a eu lieu</span>
      <strong>Ta star t'attend !</strong>
      <span class="muted">Clique pour découvrir pour qui tu prépares un cadeau spécial.</span>
    <?php endif ?>
  </span>
  <span class="btn small<?= $myStar['revealed_at'] ? '' : ' primary' ?>"><?= $myStar['revealed_at'] ? 'Voir sa liste' : 'Découvrir ma star' ?></span>
</a>
<?php endif ?>

<div class="home-duo">
<?php if (advent_exists($event) && !$event['archived']):
    $advOpened = advent_opened($me, $event);
    $advToday = advent_current_day($event);
    $advLeft = count(array_filter(range(1, 24), fn ($d) => advent_unlocked($event, $d) && !in_array($d, $advOpened, true)));
    $advWait = (int) round((strtotime(advent_door_date($event, 1)) - strtotime(advent_today())) / 86400);
    $advTodayOpen = $advToday && in_array($advToday, $advOpened, true);
    $advLate = $advLeft - ($advToday && !$advTodayOpen ? 1 : 0);
    $advWord = $advToday ? advent_words()[$advToday] : null;
?>
<section class="advent-block<?= $advToday && !$advTodayOpen ? ' is-waiting' : '' ?>">
  <span class="advent-block-num" aria-hidden="true"><?= $advToday ?: '🎄' ?></span>
  <div class="advent-block-main">
    <p class="hero-kicker">Calendrier de l'avent</p>
    <?php if (!advent_started($event)): ?>
      <h2><?= $advWait > 1 ? "Ouverture dans $advWait jours" : 'Ouverture demain !' ?></h2>
      <p class="muted">Du 1er au 24 décembre, une case à ouvrir chaque jour : une blague, une devinette, un défi… et peut-être quelques photos de famille. Les lutins sont en train de tout emballer.</p>
      <a class="btn small" href="<?= url('/avent') ?>">Jeter un œil au calendrier</a>
    <?php elseif ($advToday && !$advTodayOpen): ?>
      <h2>La case du <?= date_fr(advent_door_date($event, $advToday)) ?> t'attend</h2>
      <p class="muted">Qu'est-ce qui se cache derrière ?<?= $advLate > 0 ? ' Et tu as ' . $advLate . ' case' . ($advLate > 1 ? 's' : '') . ' en retard à rattraper.' : '' ?></p>
      <div class="inline-forms">
        <form method="post" action="<?= url('/avent/' . $advToday . '/ouvrir') ?>"><?= csrf_field() ?>
          <button class="btn primary">Ouvrir la case du jour</button></form>
        <?php if ($advLate > 0): ?><a class="btn small" href="<?= url('/avent') ?>">Voir le calendrier</a><?php endif ?>
      </div>
    <?php elseif ($advToday): ?>
      <h2><?= e($advWord[0]) ?></h2>
      <p><?= e($advWord[1]) ?></p>
      <div class="inline-forms">
        <a class="btn small" href="<?= url('/avent/' . $advToday) ?>"><?= isset($advWord[2]) ? 'Voir la réponse' : 'Revoir la case du jour' ?></a>
        <?php if ($advLate > 0): ?><a class="btn small" href="<?= url('/avent') ?>"><?= $advLate ?> case<?= $advLate > 1 ? 's' : '' ?> en retard</a><?php endif ?>
      </div>
      <p class="muted advent-next">Prochaine case demain.</p>
    <?php elseif ($advLeft): ?>
      <h2>Il te reste <?= $advLeft ?> case<?= $advLeft > 1 ? 's' : '' ?> à ouvrir</h2>
      <p class="muted">Le calendrier est terminé, mais rien n'empêche de rattraper son retard.</p>
      <a class="btn small" href="<?= url('/avent') ?>">Ouvrir le calendrier</a>
    <?php else: ?>
      <h2>Les 24 cases sont ouvertes</h2>
      <p class="muted">Calendrier terminé. Joyeux Noël !</p>
      <a class="btn small" href="<?= url('/avent') ?>">Revoir les cases</a>
    <?php endif ?>
  </div>
</section>
<?php endif ?>
<section class="advent-block list-block<?= $mine['count'] && !$mine['published'] ? ' is-draft' : '' ?>">
  <span class="advent-block-num" aria-hidden="true"><?= e(mb_strtoupper(mb_substr($me['name'], 0, 1))) ?></span>
  <div class="advent-block-main">
    <p class="hero-kicker">Ma liste
      <?php if ($mine['count']): ?><span class="state state-<?= $mine['published'] ? 'live' : 'draft' ?>"><?= $mine['published'] ? 'Publiée' : 'Brouillon' ?></span><?php endif ?></p>
    <?php if (!$mine['count']): ?>
      <h2>Ma liste est encore vide</h2>
      <p class="muted">Le Père Noël n'est pas devin : donne quelques pistes à ta famille. Rien n'est visible tant que tu ne l'as pas publiée.</p>
      <a class="btn primary" href="<?= url('/liste/' . $me['id']) ?>">Ajouter mes premières envies</a>
    <?php elseif (!$mine['published']): ?>
      <h2><?= $mine['count'] ?> envie<?= $mine['count'] > 1 ? 's' : '' ?>, pas encore publiée<?= $mine['count'] > 1 ? 's' : '' ?></h2>
      <p class="muted">Personne ne voit ta liste pour l'instant. Complète-la à ton rythme, puis publie-la quand elle est prête.</p>
      <div class="inline-forms">
        <?php if (!$event['archived']): ?>
        <form method="post" action="<?= url('/liste/' . $me['id'] . '/publier') ?>"><?= csrf_field() ?><input type="hidden" name="state" value="1"><input type="hidden" name="notify" value="1">
          <button class="btn primary">Publier ma liste</button></form>
        <?php endif ?>
        <a class="btn small" href="<?= url('/liste/' . $me['id']) ?>">La compléter</a>
      </div>
    <?php else: ?>
      <h2><?= $mine['count'] ?> envie<?= $mine['count'] > 1 ? 's' : '' ?> sur ma liste</h2>
      <p class="muted">Tes proches piochent dedans : garde-la à jour, et précise tailles, couleurs et modèles.</p>
      <a class="btn small" href="<?= url('/liste/' . $me['id']) ?>">Voir et compléter ma liste</a>
    <?php endif ?>
  </div>
</section>
</div>

<?php if ($kids): ?>
<h2 class="section-title">Les listes que tu gères</h2>
<p class="muted kids-intro">Tu remplis et publies <?= count($kids) > 1 ? 'ces listes' : 'cette liste' ?> à la place de <?= count($kids) > 1 ? 'tes enfants' : 'ton enfant' ?>.
  Contrairement à ta propre liste, tu y vois aussi ce qui est réservé : pratique pour éviter les doublons avec tes propres cadeaux.</p>
<div class="home-duo kids">
<?php foreach ($kids as $k): $kidUrl = url('/liste/' . $k['id']); $newUrl = url('/envie/nouvelle?pour=' . $k['id']); ?>
  <section class="advent-block kid-block<?= $k['count'] && !$k['published'] ? ' is-draft' : '' ?>">
    <span class="avatar big av-<?= $k['id'] % 6 ?>" aria-hidden="true"><?= e(mb_strtoupper(mb_substr($k['name'], 0, 1))) ?></span>
    <div class="advent-block-main">
      <p class="hero-kicker">Liste de <?= e($k['name']) ?>
        <?php if ($k['count']): ?><span class="state state-<?= $k['published'] ? 'live' : 'draft' ?>"><?= $k['published'] ? 'Publiée' : 'Brouillon' ?></span><?php endif ?></p>
      <?php if (!$k['count']): ?>
        <h2>Encore vide</h2>
        <p class="muted">Ajoute les envies de <?= e($k['name']) ?> : rien n'est visible tant que tu ne publies pas sa liste.</p>
        <?php if (!$event['archived']): ?><a class="btn primary" href="<?= $newUrl ?>">Ajouter ses premières envies</a><?php endif ?>
      <?php elseif (!$k['published']): ?>
        <h2><?= $k['count'] ?> envie<?= $k['count'] > 1 ? 's' : '' ?>, pas encore publiée<?= $k['count'] > 1 ? 's' : '' ?></h2>
        <p class="muted">Personne ne voit encore la liste de <?= e($k['name']) ?>. Publie-la quand elle est prête.</p>
        <div class="inline-forms">
          <?php if (!$event['archived']): ?>
          <form method="post" action="<?= url('/liste/' . $k['id'] . '/publier') ?>"><?= csrf_field() ?>
            <input type="hidden" name="state" value="1"><input type="hidden" name="notify" value="1">
            <button class="btn primary">Publier sa liste</button></form>
          <?php endif ?>
          <a class="btn small" href="<?= $kidUrl ?>">La compléter</a>
        </div>
      <?php else: ?>
        <h2><?= $k['count'] ?> envie<?= $k['count'] > 1 ? 's' : '' ?></h2>
        <p class="muted"><?= $k['free']
            ? $k['free'] . ' encore libre' . ($k['free'] > 1 ? 's' : '') . ', le reste est déjà réservé.'
            : 'Tout est réservé : pense à ajouter quelques idées.' ?></p>
        <div class="inline-forms">
          <?php if (!$event['archived']): ?><a class="btn small" href="<?= $newUrl ?>">Ajouter une envie</a><?php endif ?>
          <a class="btn small" href="<?= $kidUrl ?>">Voir sa liste</a>
        </div>
      <?php endif ?>
    </div>
  </section>
<?php endforeach ?>
</div>
<?php endif ?>

<?php if ($familyPeople): ?>
<h2 class="section-title">Les listes de la famille</h2>

<?php if (!$event['archived']): ?>
<div class="sleigh">
  <p><strong><?= $ready ?> liste<?= $ready > 1 ? 's' : '' ?> sur <?= count($people) ?></strong> dans le traîneau. <span class="muted"><?= e($sleighText) ?></span></p>
  <div class="xp sleigh-bar"><span class="xp-fill w-<?= $sleigh ?>"><span class="sleigh-icon" aria-hidden="true">🛷</span></span></div>
</div>
<?php endif ?>

<?php if (count($families) > 1): ?>
<div class="filters" role="group" aria-label="Filtrer par famille">
  <button type="button" class="chip is-on" data-filter="">Tout le monde</button>
  <?php foreach ($families as $fid => $fname): ?>
    <button type="button" class="chip" data-filter="<?= $fid ?>"><?= e($fname) ?></button>
  <?php endforeach ?>
</div>
<?php endif ?>

<div class="people">
<?php foreach ($familyPeople as $p): $live = $p['published']; ?>
  <a class="person<?= $live ? '' : ' is-draft' ?>" href="<?= url('/liste/' . $p['id']) ?>" data-fam="<?= e(implode(' ', array_keys($p['families']))) ?>">
    <span class="avatar av-<?= $p['id'] % 6 ?>" aria-hidden="true"><?= e(mb_strtoupper(mb_substr($p['name'], 0, 1))) ?></span>
    <span class="person-main">
      <strong><?= e($p['name']) ?></strong>
      <?php if ($myStar && $myStar['revealed_at'] && $myStar['id'] === $p['id']): ?><span class="state state-star">🌟 Ta star</span><?php endif ?>
      <?php if (!$live && $p['manage']): ?>
        <span class="state state-draft">Brouillon</span>
        <span class="muted"><?= $p['count'] ? $p['count'] . ' envie' . ($p['count'] > 1 ? 's' : '') . ' · à publier' : 'Liste à remplir' ?></span>
      <?php elseif (!$live): ?>
        <span class="state state-draft">En préparation</span>
        <span class="muted"><?= $p['count'] ? $p['count'] . ' idée' . ($p['count'] > 1 ? 's' : '') . ' secrète' . ($p['count'] > 1 ? 's' : '') . ' en attendant' : 'Sa liste arrive bientôt' ?></span>
      <?php else: ?>
        <span class="muted"><?= $p['count'] ?> envie<?= $p['count'] > 1 ? 's' : '' ?><?= $p['manage'] ? ' · liste que tu gères' : '' ?></span>
        <?php if ($p['free']): ?><span class="person-free"><?= $p['free'] ?> encore libre<?= $p['free'] > 1 ? 's' : '' ?></span>
        <?php else: ?><span class="muted">Tout est réservé</span><?php endif ?>
      <?php endif ?>
    </span>
  </a>
<?php endforeach ?>
</div>
<?php endif ?>

<?php endif ?>

<details class="settings">
  <summary>Réglages</summary>
  <div class="card">
  <form method="post" action="<?= url('/preferences') ?>" class="form">
    <?= csrf_field() ?>
    <label class="check"><input type="checkbox" name="notify_email" <?= $me['notify_email'] ? 'checked' : '' ?>>
      Recevoir les rappels et alertes par e-mail</label>
    <div><button class="btn small">Enregistrer</button></div>
  </form>
  <?php if (count($events) > 1): ?>
    <p class="muted">Autres éditions :</p>
    <div class="inline-forms">
    <?php foreach ($events as $ev): if ($event && $ev['id'] === $event['id']) continue; ?>
      <form method="post" action="<?= url('/edition/' . $ev['id']) ?>"><?= csrf_field() ?>
        <button class="chip"><?= e($ev['name']) ?><?= $ev['archived'] ? ' (archivée)' : '' ?></button></form>
    <?php endforeach ?>
    </div>
  <?php endif ?>
  </div>
</details>
