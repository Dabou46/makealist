<?php
$forSelf = $owner['id'] === $me['id'];
$title = $item['id'] ? ($secret ? "Modifier l'idée" : "Modifier l'envie") : ($secret ? 'Une idée pour ' . $owner['name'] : ($forSelf ? 'Nouvelle envie' : 'Nouvelle envie pour ' . $owner['name']));
$levels = [
    1 => ['❤️', "Mon envie n°1 : ce qui me ferait vraiment plaisir. Elle apparaît en tête de liste."],
    2 => ['🙂', 'Une bonne idée, sans que ce soit indispensable.'],
    3 => ['🤷', "Une petite idée en plus, pour qui cherche un complément ou un petit prix."],
];
?>
<section class="card narrow">
  <h1><?= e($title) ?></h1>
  <?php if ($secret): ?>
    <p class="hint">Tu as repéré quelque chose qui ferait plaisir à <?= e($owner['name']) ?> ? Note-le ici : toute la famille verra ton idée et pourra la réserver, sauf <?= e($owner['name']) ?>.</p>
  <?php endif ?>
  <?php foreach ($errors as $error): ?><p class="error"><?= e($error) ?></p><?php endforeach ?>

  <form method="post" action="<?= url('/envie') ?>" class="form" id="item-form">
    <?= csrf_field() ?>
    <input type="hidden" name="id" value="<?= (int) $item['id'] ?>">
    <input type="hidden" name="owner_id" value="<?= $owner['id'] ?>">

    <label>Lien vers l'article <small>Colle le lien du shop, puis « Remplir » pour récupérer le nom, le prix et la photo.</small>
      <span class="with-btn">
        <input name="url" id="f-url" inputmode="url" value="<?= e($item['url']) ?>" placeholder="https://…">
        <button type="button" class="btn" id="preview-btn">Remplir</button>
      </span>
    </label>
    <p class="muted" id="preview-msg" role="status"></p>

    <label><?= $secret ? "Qu'est-ce que c'est ?" : 'Nom' ?>
      <input name="title" id="f-title" required maxlength="200" value="<?= e($item['title']) ?>">
    </label>
    <label><?= $secret ? 'Pourquoi cette idée, quelques précisions' : 'Description, remarques' ?> <small>Taille, couleur, modèle précis…</small>
      <textarea name="description" id="f-description" rows="3" maxlength="2000"><?= e($item['description']) ?></textarea>
    </label>
    <div class="row">
      <label>Prix (€)
        <input name="price" id="f-price" inputmode="decimal" value="<?= e($item['price'] === null ? '' : str_replace('.', ',', (string) $item['price'])) ?>">
      </label>
      <label>Shop ou magasin
        <input name="shop" id="f-shop" maxlength="120" value="<?= e($item['shop']) ?>">
      </label>
    </div>

    <?php if (!$secret): ?>
    <fieldset class="levels">
      <legend>Niveau d'envie</legend>
      <p class="muted"><?= $forSelf ? 'Ça aide ta famille à savoir où viser' : 'Ça aide la famille à savoir où viser' ?> : les envies sont rangées dans cet ordre sur la liste.</p>
      <?php foreach (PRIORITIES as $value => $label): [$emoji, $help] = $levels[$value]; ?>
        <label class="level-choice">
          <input type="radio" name="priority" value="<?= $value ?>" <?= (int) $item['priority'] === $value ? 'checked' : '' ?>>
          <span class="level-emoji" aria-hidden="true"><?= $emoji ?></span>
          <span><strong><?= e($label) ?></strong><small><?= e($help) ?></small></span>
        </label>
      <?php endforeach ?>
    </fieldset>
    <?php endif ?>

    <div class="image-field">
      <label>Lien d'une photo <small>Facultatif, mais ça aide à reconnaître l'article.</small>
        <input name="image_url" id="f-image" inputmode="url" value="<?= e($item['image_url']) ?>" placeholder="https://… .jpg">
      </label>
      <button type="button" class="link help-link" data-dialog="dlg-image-help">Comment trouver le lien d'une photo ?</button>
      <p class="muted" id="image-msg" role="status"></p>
      <img id="preview-img" class="preview-img" alt="" referrerpolicy="no-referrer" <?= $item['image_url'] ? 'src="' . e($item['image_url']) . '"' : 'hidden' ?>>
    </div>

    <div class="inline-forms">
      <button class="btn primary">Enregistrer</button>
      <a class="btn" href="<?= url('/liste/' . $owner['id']) ?>">Annuler</a>
    </div>
  </form>
</section>

<dialog class="dialog help-dialog" id="dlg-image-help" aria-labelledby="dlg-image-help-t">
  <p class="hero-kicker">Petit mode d'emploi</p>
  <h2 id="dlg-image-help-t" tabindex="-1" autofocus>Trouver le lien d'une photo</h2>
  <p class="muted">Le but : récupérer l'adresse de la photo elle-même (pas celle de la page) et la coller dans le champ « Lien d'une photo ».</p>

  <h3>💻 Sur un ordinateur</h3>
  <ol>
    <li>Sur la page du produit, fais un <strong>clic droit sur la photo</strong>.</li>
    <li>Choisis <strong>« Copier l'adresse de l'image »</strong> (ou « Copier le lien de l'image »).</li>
    <li>Reviens ici et colle-la dans le champ (<kbd>Ctrl</kbd> + <kbd>V</kbd>).</li>
  </ol>

  <h3>📱 Sur un téléphone</h3>
  <ol>
    <li><strong>Appuie longuement sur la photo</strong> jusqu'à ce qu'un menu s'ouvre.</li>
    <li>Choisis <strong>« Copier l'adresse de l'image »</strong> ou <strong>« Copier le lien de l'image »</strong>, puis colle-la ici.</li>
    <li>Sur iPhone, ce menu propose parfois seulement de copier l'image elle-même, ce qui ne marche pas ici : passe alors par un ordinateur, ou laisse le champ vide.</li>
  </ol>

  <h3>🛒 Le cas Amazon</h3>
  <ul>
    <li>Le bouton « Remplir » <strong>ne fonctionne pas sur Amazon</strong> : le site bloque la lecture automatique. Remplis le nom et le prix à la main.</li>
    <li>La grande photo est « zoomable » : un clic droit dessus ouvre la loupe au lieu du bon menu.
      <strong>Clique d'abord sur la photo</strong> pour l'ouvrir en grand, puis fais le clic droit sur la photo agrandie.
      Autre astuce : le clic droit fonctionne sur les <strong>petites vignettes</strong> à gauche de la photo.</li>
    <li>Un bon lien Amazon ressemble à <code>https://m.media-amazon.com/images/I/…jpg</code>.</li>
  </ul>

  <h3>✅ Comment savoir si c'est bon ?</h3>
  <p>Dès que le lien est collé, la photo s'affiche sous le champ. Si rien n'apparaît, ou si le lien commence par <code>data:</code> ou <code>blob:</code>, réessaie avec une autre photo.
    Pas de photo ? Ce n'est pas grave : le champ est facultatif.</p>

  <div class="dialog-actions"><button type="button" class="btn primary" data-close>J'ai compris</button></div>
</dialog>
