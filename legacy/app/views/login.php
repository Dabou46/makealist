<?php $title = 'Connexion'; ?>
<section class="card narrow">
<?php if ($sent): ?>
  <h1>Regarde tes e-mails</h1>
  <p>Si cette adresse est connue, un lien de connexion vient d'y être envoyé. Il est valable 30 minutes.</p>
  <p class="muted">Rien reçu après quelques minutes ? Vérifie les indésirables, ou demande un lien à la personne qui gère le site.</p>
  <?php if ($devLink): ?>
    <p class="flash flash-link">Mode développement : <a href="<?= e($devLink) ?>">ouvrir le lien de connexion</a></p>
  <?php endif ?>
  <p><a href="<?= url('/connexion') ?>">Essayer une autre adresse</a></p>
<?php else: ?>
  <h1>Connexion</h1>
  <p class="muted">Pas de mot de passe : indique ton adresse e-mail, tu recevras un lien pour entrer.</p>
  <form method="post" action="<?= url('/connexion') ?>" class="form">
    <?= csrf_field() ?>
    <label>Adresse e-mail
      <input type="email" name="email" required autofocus autocomplete="email">
    </label>
    <button class="btn primary">Recevoir mon lien</button>
  </form>
<?php endif ?>
</section>
