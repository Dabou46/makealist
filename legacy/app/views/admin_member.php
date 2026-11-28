<?php $title = $member['id'] ? 'Modifier ' . $member['name'] : 'Nouveau membre'; ?>
<section class="card narrow">
  <h1><?= e($title) ?></h1>
  <?php foreach ($errors as $error): ?><p class="error"><?= e($error) ?></p><?php endforeach ?>

  <form method="post" action="<?= url('/admin/membre') ?>" class="form">
    <?= csrf_field() ?>
    <input type="hidden" name="id" value="<?= (int) $member['id'] ?>">
    <label>Prénom
      <input name="name" required maxlength="80" value="<?= e($member['name']) ?>">
    </label>
    <label class="check"><input type="checkbox" name="is_child" id="is-child" <?= $member['is_child'] ? 'checked' : '' ?>>
      Enfant sans compte — sa liste est gérée par un adulte</label>

    <label data-adult>Adresse e-mail <small>Elle sert à se connecter.</small>
      <input type="email" name="email" value="<?= e($member['email']) ?>">
    </label>

    <fieldset>
      <legend>Familles</legend>
      <?php foreach ($families as $f): ?>
        <label class="check"><input type="checkbox" name="families[]" value="<?= $f['id'] ?>" <?= in_array($f['id'], $familyIds, false) ? 'checked' : '' ?>>
          <?= e($f['name']) ?></label>
      <?php endforeach ?>
    </fieldset>

    <fieldset data-child>
      <legend>Qui gère sa liste ?</legend>
      <?php foreach ($adults as $a): ?>
        <label class="check"><input type="checkbox" name="guardians[]" value="<?= $a['id'] ?>" <?= in_array($a['id'], $guardianIds, false) ? 'checked' : '' ?>>
          <?= e($a['name']) ?></label>
      <?php endforeach ?>
    </fieldset>

    <?php $perms = $member['id'] ? user_permissions($member['id']) : []; foreach (PERMISSIONS as $perm => $permLabel): ?>
    <label class="check" data-adult><input type="checkbox" name="perms[]" value="<?= $perm ?>" <?= in_array($perm, $perms, true) ? 'checked' : '' ?>>
      <span><?= e($permLabel) ?><small class="muted"> — réservé aux gestionnaires ; à n'accorder qu'à une personne de confiance, qui n'en parlera pas.</small></span></label>
    <?php endforeach ?>

    <label class="check" data-adult><input type="checkbox" name="is_admin" <?= $member['is_admin'] ? 'checked' : '' ?>>
      Peut gérer le site (membres, familles, éditions)</label>

    <div class="inline-forms">
      <button class="btn primary">Enregistrer</button>
      <a class="btn" href="<?= url('/admin') ?>">Annuler</a>
    </div>
  </form>

  <?php if ($deletable && $member['id'] !== $me['id']): ?>
  <form method="post" action="<?= url('/admin/membre/' . $member['id'] . '/supprimer') ?>" data-confirm="Supprimer définitivement <?= e($member['name']) ?> ?" class="danger-zone">
    <?= csrf_field() ?><button class="link">Supprimer ce membre</button>
  </form>
  <?php endif ?>
</section>
