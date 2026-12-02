@extends('layouts.app', ['title' => $item->exists ? ($secret ? "Modifier l'idée" : "Modifier l'envie") : ($secret ? 'Une idée pour '.$owner->name : 'Nouvelle envie')])
@section('content')
@php
  $forSelf = $owner->is(auth()->user());
  $title = $item->exists ? ($secret ? "Modifier l'idée" : "Modifier l'envie") : ($secret ? 'Une idée pour '.$owner->name : ($forSelf ? 'Nouvelle envie' : 'Nouvelle envie pour '.$owner->name));
  $levels = [
      1 => ['❤️', 'Mon envie n°1 : ce qui me ferait vraiment plaisir. Elle apparaît en tête de liste.'],
      2 => ['🙂', 'Une bonne idée, sans que ce soit indispensable.'],
      3 => ['🤷', 'Une petite idée en plus, pour qui cherche un complément ou un petit prix.'],
  ];
  $back = route('lists.show', [$list->event_id, $owner->id]);
  $price = old('price', $item->price === null ? '' : str_replace('.', ',', (string) (float) $item->price));
@endphp
<section class="card narrow">
  <h1>{{ $title }}</h1>
  @if ($secret && $list->event->mode === 'surprise')
    <p class="hint">Propose le cadeau à offrir à {{ $owner->name }} : les autres participants le verront et pourront mettre leur part. {{ $owner->name }} ne verra rien.</p>
  @elseif ($secret)
    <p class="hint">Tu as repéré quelque chose qui ferait plaisir à {{ $owner->name }} ? Note-le ici : tes proches verront ton idée et pourront la réserver, sauf {{ $owner->name }}.</p>
  @endif
  @foreach ($errors->all() as $error)<p class="error">{{ $error }}</p>@endforeach

  <form method="post" action="{{ $item->exists ? route('items.update', $item) : route('items.store', $list) }}" class="form" id="item-form">
    @csrf @if ($item->exists) @method('put') @endif

    <label>Lien vers l'article <small>Colle le lien du shop, puis « Remplir » pour récupérer le nom, le prix et la photo.</small>
      <span class="with-btn">
        <input name="url" id="f-url" inputmode="url" value="{{ old('url', $item->url) }}" placeholder="https://…">
        <button type="button" class="btn" id="preview-btn">Remplir</button>
      </span>
    </label>
    <p class="muted" id="preview-msg" role="status"></p>

    <label>{{ $secret ? "Qu'est-ce que c'est ?" : 'Nom' }}
      <input name="title" id="f-title" required maxlength="200" value="{{ old('title', $item->title) }}">
    </label>
    <label>{{ $secret ? 'Pourquoi cette idée, quelques précisions' : 'Description, remarques' }} <small>Taille, couleur, modèle précis…</small>
      <textarea name="description" id="f-description" rows="3" maxlength="2000">{{ old('description', $item->description) }}</textarea>
    </label>
    <div class="row">
      <label>Prix (€)
        <input name="price" id="f-price" inputmode="decimal" value="{{ $price }}">
      </label>
      <label>Shop ou magasin
        <input name="shop" id="f-shop" maxlength="120" value="{{ old('shop', $item->shop) }}">
      </label>
    </div>

    @unless ($secret)
    <fieldset class="levels">
      <legend>Niveau d'envie</legend>
      <p class="muted">{{ $forSelf ? 'Ça aide tes proches à savoir où viser' : 'Ça aide les proches à savoir où viser' }} : les envies sont rangées dans cet ordre sur la liste.</p>
      @foreach ($priorities as $value => $label)
        <label class="level-choice">
          <input type="radio" name="priority" value="{{ $value }}" @checked((int) old('priority', $item->priority ?? 2) === $value)>
          <span class="level-emoji" aria-hidden="true">{{ $levels[$value][0] }}</span>
          <span><strong>{{ $label }}</strong><small>{{ $levels[$value][1] }}</small></span>
        </label>
      @endforeach
    </fieldset>
    @endunless

    @php($event = $list->event)
    @if ($event->hasFeature('quantities') || $event->hasFeature('group_only'))
    <fieldset class="item-options">
      <legend>Comment l'offrir</legend>
      @if ($event->hasFeature('quantities'))
      <label class="qty-field">Nombre d'exemplaires <small>ex. 6 bodys, 8 verres : chacun réserve le nombre qu'il offre.</small>
        <input type="number" name="quantity" min="1" max="99" value="{{ old('quantity', $item->quantity ?? 1) }}">
      </label>
      @endif
      @if ($event->hasFeature('group_only'))
      <label class="check"><input type="checkbox" name="group_only" value="1" @checked(old('group_only', $item->exists ? $item->group_only : $event->mode === 'surprise'))>
        <span><strong>À financer à plusieurs</strong> <small>Pour un cadeau cher : pas de « Je le prends », chacun met ce qu'il veut et une jauge montre où en est la cagnotte.</small></span></label>
      @endif
    </fieldset>
    @endif

    <div class="image-field">
      <label>Lien d'une photo <small>Facultatif, mais ça aide à reconnaître l'article.</small>
        <input name="image_url" id="f-image" inputmode="url" value="{{ old('image_url', $item->image_url) }}" placeholder="https://… .jpg">
      </label>
      <button type="button" class="link help-link" data-dialog="dlg-image-help">Comment trouver le lien d'une photo ?</button>
      <p class="muted" id="image-msg" role="status"></p>
      <img id="preview-img" class="preview-img" alt="" referrerpolicy="no-referrer" @if (old('image_url', $item->image_url)) src="{{ old('image_url', $item->image_url) }}" @else hidden @endif>
    </div>

    <div class="inline-forms">
      <button class="btn primary">Enregistrer</button>
      <a class="btn" href="{{ $back }}">Annuler</a>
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
@endsection
