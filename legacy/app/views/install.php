<?php $title = 'Installation'; ?>
<section class="card narrow">
  <h1>Bienvenue !</h1>
  <p class="muted">Première mise en route : crée ton compte d'organisateur, tes familles et la première édition. Tout reste modifiable ensuite.</p>

  <?php foreach ($errors as $error): ?><p class="error"><?= e($error) ?></p><?php endforeach ?>

  <form method="post" action="<?= url('/installation') ?>" class="form">
    <?= csrf_field() ?>
    <label>Ton prénom
      <input name="name" required maxlength="80" value="<?= e($old['name'] ?? '') ?>" autocomplete="given-name">
    </label>
    <label>Ton adresse e-mail <small>Elle sert à te connecter, sans mot de passe.</small>
      <input type="email" name="email" required value="<?= e($old['email'] ?? '') ?>" autocomplete="email">
    </label>
    <label>Première famille
      <input name="family1" required maxlength="80" placeholder="ex. Famille Dupont" value="<?= e($old['family1'] ?? '') ?>">
    </label>
    <label>Deuxième famille <small>Facultatif — tu pourras en ajouter d'autres.</small>
      <input name="family2" maxlength="80" placeholder="ex. Famille Martin" value="<?= e($old['family2'] ?? '') ?>">
    </label>
    <div class="row">
      <label>Édition
        <input name="event" required maxlength="80" value="<?= e($old['event'] ?? '') ?>">
      </label>
      <label>Date
        <input type="date" name="date" required value="<?= e($old['date'] ?? '') ?>">
      </label>
    </div>
    <button class="btn primary">Installer</button>
  </form>
</section>
