<?php
$title = 'Message';
$otherName = $side === 'asker' ? $thread['owner_name'] : ($thread['anonymous'] ? ANONYMOUS_NAME : $thread['asker_name']);
$archived = find_event($thread['event_id'])['archived'];
?>
<section class="card narrow thread">
  <p class="hero-kicker"><?= $thread['item_id'] ? 'Question sur une envie' : 'Message' ?></p>
  <h1><?= $side === 'asker' ? 'Avec ' . e($otherName) : 'De ' . e($otherName) ?></h1>
  <?php if ($thread['item_id']): ?>
    <p class="thread-about">À propos de
      <?php if ($thread['item_title'] && !$thread['item_deleted']): ?>
        <a href="<?= url('/liste/' . $thread['owner_id'] . '#envie-' . $thread['item_id']) ?>">« <?= e($thread['item_title']) ?> »</a>
      <?php else: ?>« <?= e($thread['item_title'] ?? 'envie retirée') ?> » <span class="muted">(retirée de la liste)</span><?php endif ?>
      <?php if ($thread['owner_id'] !== $me['id'] && $side === 'owner'): ?> · liste de <?= e($thread['owner_name']) ?><?php endif ?></p>
  <?php endif ?>
  <?php if ($side === 'asker' && $thread['anonymous']): ?>
    <p class="hint">Tu as écrit en anonyme : <?= find_user($thread['owner_id'])['is_child'] ? 'les parents de ' . e($thread['owner_name']) . ' voient' : e($thread['owner_name']) . ' voit' ?> « <?= ANONYMOUS_NAME ?> » à la place de ton prénom.</p>
  <?php elseif ($side === 'owner' && $thread['anonymous']): ?>
    <p class="hint">Cette personne a choisi de rester anonyme : tu peux lui répondre sans savoir qui c'est. Chut, c'est peut-être pour une surprise !</p>
  <?php endif ?>
  <?php if ($thread['item_id']): ?>
    <p class="muted">Les questions sur une envie et leurs réponses sont visibles par la famille sous l'envie (sans le nom si l'auteur est anonyme).</p>
  <?php endif ?>

  <ol class="plain bubbles">
    <?php foreach ($messages as $m): $mineMsg = $m['author_id'] === $me['id']; $who = message_author($thread, $m, $me['id']); ?>
    <li class="bubble<?= $mineMsg ? ' is-mine' : '' ?>">
      <p class="bubble-who"><?= e($who) ?> <span class="muted">· <?= date('d/m à H:i', strtotime($m['created_at'])) ?></span></p>
      <p class="bubble-body"><?= nl2br(e($m['body'])) ?></p>
    </li>
    <?php endforeach ?>
  </ol>

  <?php if (!$archived): ?>
  <form method="post" action="<?= url('/messages/' . $thread['id']) ?>" class="form reply-form"><?= csrf_field() ?>
    <label>Ta réponse
      <textarea name="body" rows="3" maxlength="2000" required placeholder="<?= $side === 'owner' && $thread['item_id'] ? 'ex. Je fais du 41, en noir de préférence.' : 'Écris ta réponse…' ?>"></textarea></label>
    <div class="inline-forms">
      <button class="btn primary">Envoyer</button>
      <a class="btn" href="<?= url('/messages') ?>">Tous les messages</a>
    </div>
  </form>
  <?php endif ?>
</section>
