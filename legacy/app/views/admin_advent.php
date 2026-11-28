<?php
$title = "Calendrier de l'avent";
$words = advent_words();
?>
<div class="head">
  <h1>Remplir le calendrier</h1>
  <a class="btn" href="<?= url('/admin') ?>">Retour à la gestion</a>
</div>
<p class="hint">Chaque case contient déjà un petit mot. Ajoute ici des photos ou des messages : ils n'apparaîtront qu'à l'ouverture de la case, le jour venu.
  Une photo « réservée à une famille » n'est jamais montrée à l'autre.</p>

<?php for ($day = 1; $day <= 24; $day++): $entries = $byDay[$day] ?? []; ?>
<section class="card advent-admin" id="case-<?= $day ?>">
  <h2><span class="door-chip"><?= $day ?></span> <?= date_fr(advent_door_date($event, $day)) ?></h2>
  <p class="muted"><?= e($words[$day][0]) ?> — <?= e($words[$day][1]) ?></p>

  <?php foreach ($entries as $entry): ?>
    <div class="advent-entry">
      <?php if ($entry['file']): ?><img src="<?= url('/avent/photo/' . $entry['id']) ?>" alt="" loading="lazy"><?php endif ?>
      <div>
        <?php if ($entry['caption']): ?><p><?= nl2br(e($entry['caption'])) ?></p><?php endif ?>
        <span class="tag"><?= e($entry['family_name'] ?? 'Tout le monde') ?></span>
      </div>
      <form method="post" action="<?= url('/admin/avent/' . $entry['id'] . '/supprimer') ?>" data-confirm="Retirer cet élément de la case <?= $day ?> ?"><?= csrf_field() ?>
        <button class="link">Retirer</button></form>
    </div>
  <?php endforeach ?>

  <details class="group-form">
    <summary>Ajouter une photo ou un message</summary>
    <form method="post" action="<?= url('/admin/avent') ?>" enctype="multipart/form-data" class="form">
      <?= csrf_field() ?>
      <input type="hidden" name="day" value="<?= $day ?>">
      <label>Photo <small>Facultatif. Elle est réduite automatiquement avant l'envoi.</small>
        <input type="file" name="photo" accept="image/jpeg,image/png,image/webp,image/gif" data-resize></label>
      <label>Message ou légende <small>Facultatif.</small>
        <textarea name="caption" rows="2" maxlength="500" placeholder="ex. Noël 1998, qui reconnaît ce pull ?"></textarea></label>
      <label>Visible par
        <select name="family_id">
          <option value="0">Tout le monde</option>
          <?php foreach ($families as $f): ?><option value="<?= $f['id'] ?>"><?= e($f['name']) ?> uniquement</option><?php endforeach ?>
        </select></label>
      <div><button class="btn primary">Ajouter à la case <?= $day ?></button></div>
    </form>
  </details>
</section>
<?php endfor ?>
