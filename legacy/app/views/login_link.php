<?php $title = 'Connexion'; ?>
<section class="card narrow center">
<?php if ($token): ?>
  <h1>Te voilà !</h1>
  <form method="post" action="<?= url('/connexion/lien') ?>" data-autosubmit>
    <?= csrf_field() ?>
    <input type="hidden" name="t" value="<?= e($token) ?>">
    <button class="btn primary">Entrer</button>
  </form>
<?php else: ?>
  <h1>Lien expiré</h1>
  <p>Ce lien a déjà servi ou n'est plus valable.</p>
  <p><a class="btn primary" href="<?= url('/connexion') ?>">Demander un nouveau lien</a></p>
<?php endif ?>
</section>
