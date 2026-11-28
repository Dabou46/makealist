<!doctype html>
<html lang="fr">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex, nofollow">
<title><?= e($title ?? config('app_name')) ?> · <?= e(config('app_name')) ?></title>
<link rel="icon" href="<?= url('/assets/favicon.svg') ?>" type="image/svg+xml">
<link rel="stylesheet" href="<?= url('/assets/app.css') ?>?v=<?= filemtime(ROOT_DIR . '/public/assets/app.css') ?>">
<script src="<?= url('/assets/app.js') ?>?v=<?= filemtime(ROOT_DIR . '/public/assets/app.js') ?>" defer></script>
</head>
<body data-base="<?= e(base_path()) ?>">
<header class="top">
  <div class="wrap top-in">
    <a class="brand" href="<?= url('/') ?>">
      <svg viewBox="0 0 32 32" width="30" height="30" aria-hidden="true"><path d="M15 17C9 18 5 15 3 9c5-1 9 0 12 8z" fill="#2f6b52"/><path d="M17 17c6 1 10-2 12-8-5-1-9 0-12 8z" fill="#43866a"/><circle cx="12.6" cy="20" r="3.3" fill="#b5443b"/><circle cx="19.4" cy="20" r="3.3" fill="#b5443b"/><circle cx="16" cy="25" r="3.3" fill="#c9584e"/></svg>
      <?= e(config('app_name')) ?></a>
    <?php if ($me): ?>
    <nav class="nav">
      <a href="<?= url('/') ?>">Accueil<?php if ($unread): ?> <span class="dot"><?= $unread ?></span><?php endif ?></a>
      <a href="<?= url('/liste/' . $me['id']) ?>">Ma liste</a>
      <a href="<?= url('/mes-achats') ?>">Mes achats</a>
      <?php $unreadMsg = unread_messages($me, $event); ?><a href="<?= url('/messages') ?>">Messages<?php if ($unreadMsg): ?> <span class="dot"><?= $unreadMsg ?></span><?php endif ?></a>
      <?php if (advent_exists($event) && !$event['archived']): ?><a href="<?= url('/avent') ?>">Avent</a><?php endif ?>
      <?php if ($me['is_admin']): ?><a href="<?= url('/admin') ?>">Gestion</a><?php endif ?>
      <form method="post" action="<?= url('/deconnexion') ?>"><?= csrf_field() ?><button class="link">Quitter</button></form>
    </nav>
    <?php endif ?>
  </div>
  <div class="lights" aria-hidden="true"></div>
</header>

<main class="wrap">
  <?php if ($me && $event && empty($hideEvent)): ?>
    <p class="event-line"><span class="pill"><?= e($event['name']) ?></span>
      <?php $d = days_until($event['event_date']); if ($event['archived']): ?><strong>Édition archivée</strong>
      <?php elseif ($d > 0): ?>dans <?= $d ?> jour<?= $d > 1 ? 's' : '' ?><?php else: ?><?= date_fr($event['event_date']) ?><?php endif ?></p>
  <?php endif ?>

  <?php if ($flash): ?>
    <div class="flash flash-<?= e($flash['type']) ?>" role="status">
      <?= e($flash['message']) ?>
      <?php if (!empty($flash['link'])): ?>
        <div class="copy-row">
          <input type="text" readonly value="<?= e($flash['link']) ?>" aria-label="Lien de connexion">
          <button type="button" class="btn small" data-copy="<?= e($flash['link']) ?>">Copier</button>
        </div>
      <?php endif ?>
    </div>
  <?php endif ?>

  <?= $content ?>
</main>

<div class="toasts" aria-live="polite">
  <?php foreach ($newBadges as [$icon, $name, , $points]): ?>
    <a class="toast" href="<?= url('/succes') ?>">
      <span class="toast-icon" aria-hidden="true"><?= $icon ?></span>
      <span><small>Succès débloqué · +<?= $points ?> points</small><strong><?= e($name) ?></strong></span>
    </a>
  <?php endforeach ?>
</div>

<footer class="wrap foot"><span class="star" aria-hidden="true">✦</span> Fait maison, pour la famille <span class="star" aria-hidden="true">✦</span></footer>
</body>
</html>
