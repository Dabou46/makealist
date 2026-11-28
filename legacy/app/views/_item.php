<?php
// Une carte « envie ». Structure fixe pour toutes les cartes :
// en-tête (vignette, titre, prix) · étiquettes · description · pied (lien + action principale).
$res = $it['res'];
$mine = null;
foreach ($res as $r) {
    if ($r['user_id'] === $me['id']) {
        $mine = $r;
    }
}
$sum = array_sum(array_map(fn ($r) => (float) $r['amount'], $res));
$action = url('/envie/' . $it['id']);
$status = $showRes ? $it['status'] : null;
$editable = !$readOnly && can_edit_item($me, $it);
$dialog = 'dlg-' . $it['id'];
// Questions sur l'envie : le « côté destinataire » (la personne, ou les parents d'un enfant) y répond.
$qs = $questions[$it['id']] ?? [];
$ownerSide = can_manage_list($me, $it['owner_id']);
$canAsk = !$readOnly && !$ownerSide && !$it['is_secret'];
$waiting = count(array_filter($qs, fn ($t) => count($t['messages']) === 1));
$badges = [
    'free'         => ['free', 'Libre'],
    'taken'        => $mine ? ['mine', 'Réservé par toi'] : ['taken', 'Réservé'],
    'group_open'   => $mine ? ['mine', 'Tu participes'] : ['group', 'Cadeau commun'],
    'group_closed' => $mine ? ['mine', 'Tu participes'] : ['taken', 'Commun · complet'],
];
?>
<article class="item<?= $status ? ' st-' . $status : '' ?><?= $mine ? ' is-mine' : '' ?>" id="envie-<?= $it['id'] ?>"<?= $status ? ' data-status="' . $status . '"' : '' ?>>
  <div class="item-top">
    <?php if ($it['image_url']): ?>
      <span class="thumb"><img class="item-img" src="<?= e($it['image_url']) ?>" alt="" loading="lazy" referrerpolicy="no-referrer"></span>
    <?php else: ?>
      <span class="thumb thumb-empty prio-bg-<?= $it['priority'] ?>" aria-hidden="true"><?= icon('gift') ?></span>
    <?php endif ?>
    <div class="item-head">
      <h2><?= e($it['title']) ?></h2>
      <p class="item-price">
        <?php if ($it['price'] !== null): ?><strong><?= eur($it['price']) ?></strong><?php endif ?>
        <?php if ($it['shop']): ?><span><?= e($it['shop']) ?></span><?php endif ?>
      </p>
    </div>
    <?php if ($status): [$tone, $label] = $badges[$status]; ?>
      <span class="badge-status bs-<?= $tone ?>"><?= $tone === 'mine' ? icon('check') : '' ?><?= e($label) ?></span>
    <?php endif ?>
  </div>

  <p class="tags">
    <?php if ($status): ?><span class="badge-status in-tags bs-<?= $tone ?>"><?= $tone === 'mine' ? icon('check') : '' ?><?= e($label) ?></span><?php endif ?>
    <?php if (!$it['is_secret']): ?><span class="tag prio-<?= $it['priority'] ?>"><?= e(PRIORITIES[$it['priority']] ?? '') ?></span><?php endif ?>
    <?php if ($it['is_secret']): ?><span class="tag secret">Idée secrète de <?= e($it['creator_name']) ?></span><?php endif ?>
  </p>

  <?php if ($it['description']): ?><p class="desc" data-clamp><?= nl2br(e($it['description'])) ?></p><?php endif ?>

  <?php if ($status === 'group_open' || $status === 'group_closed'): ?>
  <div class="group-box">
    <?php if ($it['price'] !== null && (float) $it['price'] > 0): $pct = min(100, (int) round($sum / (float) $it['price'] * 20) * 5); ?>
      <div class="xp group-bar"><span class="xp-fill w-<?= $pct ?>"></span></div>
      <p class="muted"><strong><?= eur($sum) ?: '0 €' ?></strong> réunis sur <?= eur($it['price']) ?></p>
    <?php endif ?>
    <ul class="plain parts">
      <?php foreach ($res as $r): ?>
        <li><span class="avatar mini av-<?= $r['user_id'] % 6 ?>" aria-hidden="true"><?= e(mb_strtoupper(mb_substr($r['name'], 0, 1))) ?></span>
          <?= $r['user_id'] === $me['id'] ? 'Toi' : e($r['name']) ?><?= $r['amount'] !== null ? ' · ' . eur($r['amount']) : '' ?><?= $r['note'] ? ' <span class="muted">— ' . e($r['note']) . '</span>' : '' ?></li>
      <?php endforeach ?>
    </ul>
  </div>
  <?php elseif ($status === 'taken' && $mine && $mine['note']): ?>
    <p class="muted item-note">Ta note : <?= e($mine['note']) ?></p>
  <?php elseif ($status === 'taken' && !$mine && has_perm($me, 'see_reservations')): $r = $res[0]; ?>
    <?php // Vue privée « Qui offre quoi » : le nom n'est jamais calculé pour sa propre liste ($status y est vide). ?>
    <p class="who-note" title="Visible uniquement par toi">
      <span class="avatar mini av-<?= $r['user_id'] % 6 ?>" aria-hidden="true"><?= e(mb_strtoupper(mb_substr($r['name'], 0, 1))) ?></span>
      <span>Réservé par <strong><?= e($r['name']) ?></strong><?= $r['purchased'] ? ' · acheté ✓' : '' ?><?= $r['note'] ? ' — ' . e($r['note']) : '' ?></span>
      <span class="who-lock" aria-label="Visible uniquement par toi">🤫</span>
    </p>
  <?php endif ?>

  <?php if ($qs): ?>
  <details class="qa"<?= $ownerSide && $waiting ? ' open' : '' ?>>
    <summary><?= icon('chat') ?> <?= count($qs) ?> question<?= count($qs) > 1 ? 's' : '' ?>
      <?php if ($waiting): ?><span class="qa-wait"><?= $ownerSide ? ($waiting > 1 ? "$waiting à répondre" : 'à répondre') : 'en attente de réponse' ?></span><?php endif ?></summary>
    <ul class="plain qa-list">
      <?php foreach ($qs as $t): [$q] = $t['messages']; $answers = array_slice($t['messages'], 1); ?>
      <li>
        <p class="qa-q"><span class="qa-who"><?= e(message_author($t, $q, $me['id'])) ?></span> <?= nl2br(e($q['body'])) ?></p>
        <?php foreach ($answers as $a): ?>
          <p class="qa-a"><span class="qa-who"><?= e(message_author($t, $a, $me['id'])) ?></span> <?= nl2br(e($a['body'])) ?></p>
        <?php endforeach ?>
        <?php if (!$answers && $ownerSide && !$readOnly): ?>
          <form method="post" action="<?= url('/messages/' . $t['id']) ?>" class="qa-reply"><?= csrf_field() ?>
            <input type="hidden" name="back" value="liste">
            <input name="body" required maxlength="2000" placeholder="Ta réponse…" aria-label="Réponse à la question">
            <button class="btn small primary">Répondre</button>
          </form>
        <?php elseif (!$answers): ?>
          <p class="muted qa-pending">Pas encore de réponse.</p>
        <?php endif ?>
      </li>
      <?php endforeach ?>
    </ul>
  </details>
  <?php endif ?>

  <div class="item-fill"></div>
  <div class="item-foot">
    <div class="item-links">
      <?php if ($it['url']): ?>
        <a class="icon-btn" href="<?= e($it['url']) ?>" target="_blank" rel="noopener noreferrer"><?= icon('external') ?><span>Voir l'article</span></a>
      <?php endif ?>
      <?php if ($canAsk): ?>
        <button type="button" class="icon-btn" data-dialog="q-<?= $it['id'] ?>" title="Poser une question sur cette envie"><?= icon('chat') ?><span>Une question ?</span></button>
      <?php endif ?>
      <?php if ($editable): ?>
        <?php if ($status): ?><a class="icon-btn" href="<?= $action ?>/modifier" title="Modifier"><?= icon('edit') ?><span class="sr">Modifier</span></a><?php endif ?>
        <form method="post" action="<?= $action ?>/supprimer" data-confirm="Retirer « <?= e($it['title']) ?> » de la liste ?"><?= csrf_field() ?>
          <button class="icon-btn danger" title="Retirer"><?= icon('trash') ?><span class="sr">Retirer</span></button></form>
      <?php endif ?>
    </div>

    <?php if (!$status && $editable): ?>
    <div class="item-actions">
      <a class="btn small" href="<?= $action ?>/modifier"><?= icon('edit') ?> Modifier</a>
    </div>
    <?php endif ?>
    <?php if ($status && !$readOnly): ?>
    <div class="item-actions">
      <?php if ($status === 'free'): ?>
        <button type="button" class="btn small" data-dialog="<?= $dialog ?>"><?= icon('users') ?> À plusieurs</button>
        <form method="post" action="<?= $action ?>/reserver"><?= csrf_field() ?><input type="hidden" name="kind" value="full">
          <button class="btn small primary">Je le prends</button></form>
      <?php elseif ($status === 'taken' && $mine): ?>
        <form method="post" action="<?= $action ?>/liberer" data-confirm="Libérer « <?= e($it['title']) ?> » ? Quelqu'un d'autre pourra le réserver."><?= csrf_field() ?>
          <button class="btn small">Libérer</button></form>
      <?php elseif ($mine || $status === 'group_open'): ?>
        <button type="button" class="btn small<?= $mine ? '' : ' primary' ?>" data-dialog="<?= $dialog ?>"><?= $mine ? 'Ma participation' : 'Participer' ?></button>
      <?php endif ?>
    </div>
    <?php endif ?>
  </div>

  <?php if ($status && !$readOnly && ($status === 'free' || $mine || $status === 'group_open')): ?>
  <dialog class="dialog" id="<?= $dialog ?>" aria-labelledby="<?= $dialog ?>-t">
    <form method="post" action="<?= $action ?>/reserver" class="form"><?= csrf_field() ?>
      <input type="hidden" name="kind" value="part">
      <p class="hero-kicker">Cadeau commun</p>
      <h2 id="<?= $dialog ?>-t"><?= e($it['title']) ?></h2>
      <p class="muted"><?= $status === 'free'
          ? 'Tu lances un cadeau à plusieurs : les autres pourront se joindre à toi et indiquer leur part.'
          : 'Indique combien tu mets. Les autres participants voient le total réuni.' ?></p>
      <label>Ma participation (€) <input name="amount" inputmode="decimal" placeholder="ex. 20" value="<?= e($mine['amount'] ?? '') ?>"></label>
      <label>Un mot pour les autres <small>Facultatif.</small>
        <input name="note" maxlength="255" placeholder="ex. Je m'occupe de la commande" value="<?= e($mine['note'] ?? '') ?>"></label>
      <div class="dialog-actions">
        <button type="button" class="btn" data-close>Annuler</button>
        <button class="btn primary"><?= $status === 'free' ? 'Lancer le cadeau commun' : 'Enregistrer' ?></button>
      </div>
    </form>
    <?php if ($mine && $status !== 'free'): ?>
    <div class="dialog-more">
      <form method="post" action="<?= $action ?>/complet"><?= csrf_field() ?>
        <button class="link"><?= $status === 'group_closed' ? 'Rouvrir aux participations' : 'Marquer le cadeau comme complet' ?></button></form>
      <form method="post" action="<?= $action ?>/liberer"><?= csrf_field() ?><button class="link">Me retirer</button></form>
    </div>
    <?php endif ?>
  </dialog>
  <?php endif ?>

  <?php if ($canAsk): ?>
  <dialog class="dialog" id="q-<?= $it['id'] ?>" aria-labelledby="q-<?= $it['id'] ?>-t">
    <form method="post" action="<?= $action ?>/question" class="form"><?= csrf_field() ?>
      <input type="hidden" name="back" value="liste">
      <p class="hero-kicker">Une question sur cette envie</p>
      <h2 id="q-<?= $it['id'] ?>-t"><?= e($it['title']) ?></h2>
      <p class="muted">La réponse s'affichera sous l'envie, pour toute la famille : pratique, personne n'aura à reposer la même question.</p>
      <label>Ta question
        <textarea name="body" rows="3" maxlength="2000" required placeholder="ex. Quelle pointure ? Plutôt noir ou blanc ?"></textarea></label>
      <label class="check sign-check"><input type="checkbox" name="sign"><span>Signer avec mon prénom<small>Sinon, tu restes « <?= ANONYMOUS_NAME ?> ».</small></span></label>
      <div class="dialog-actions">
        <button type="button" class="btn" data-close>Annuler</button>
        <button class="btn primary">Envoyer la question</button>
      </div>
    </form>
  </dialog>
  <?php endif ?>
</article>
