<?php $title = 'Messages'; ?>
<div class="list-head">
  <h1>Messages</h1>
</div>
<p class="hint">Pour poser une question sur une envie (une taille, une couleur…), utilise le bouton « Une question ? » sur sa carte.
  Pour écrire plus largement à quelqu'un, passe par « Écrire à… » en haut de sa liste. Dans les deux cas, tu peux rester anonyme.</p>

<?php if (!$threads): ?>
  <p class="card empty">Pas encore de message. Les lutins sont discrets cette année…</p>
<?php else: ?>
<ul class="plain thread-list">
  <?php foreach ($threads as $t):
      $side = thread_side($t, $me['id']);
      $other = $side === 'asker' ? $t['owner_name'] : ($t['anonymous'] ? ANONYMOUS_NAME : $t['asker_name']);
      $forChild = $side === 'owner' && $t['owner_id'] !== $me['id'];
  ?>
  <li>
    <a class="thread-row<?= $t['unread'] ? ' is-unread' : '' ?>" href="<?= url('/messages/' . $t['id']) ?>">
      <span class="avatar<?= $side === 'owner' && $t['anonymous'] ? ' anon' : ' av-' . ($side === 'asker' ? $t['owner_id'] : $t['asker_id']) % 6 ?>" aria-hidden="true">
        <?= $side === 'owner' && $t['anonymous'] ? '🎭' : e(mb_strtoupper(mb_substr($other, 0, 1))) ?></span>
      <span class="thread-main">
        <span class="thread-title">
          <strong><?= $side === 'asker' ? 'À ' . e($other) : 'De ' . e($other) ?></strong>
          <?php if ($forChild): ?><span class="tag">pour <?= e($t['owner_name']) ?></span><?php endif ?>
          <?php if ($side === 'asker' && $t['anonymous']): ?><span class="tag">envoyé en anonyme</span><?php endif ?>
        </span>
        <span class="muted"><?= $t['item_id'] ? '💬 À propos de « ' . e($t['item_title'] ?? 'envie retirée') . ' »' : '✉️ Message' ?></span>
        <span class="thread-last"><?= e(mb_strimwidth($t['last_body'], 0, 110, '…')) ?></span>
      </span>
      <span class="thread-meta">
        <span class="muted"><?= date('d/m', strtotime($t['last_at'])) ?></span>
        <?php if ($t['unread']): ?><span class="dot"><?= $t['unread'] ?></span><?php endif ?>
      </span>
    </a>
  </li>
  <?php endforeach ?>
</ul>
<?php endif ?>
