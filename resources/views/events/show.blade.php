@extends('layouts.app', ['title' => $event->name])
@section('content')
@php($me = auth()->user())
<section class="hero">
  <p class="hero-kicker">{{ $event->typeLabel() }} · {{ $circles->pluck('name')->join(', ', ' et ') }}</p>
  <h1>{{ $event->name }}</h1>
  <p class="hero-text">@include('partials.when')@if ($event->budget !== null) · budget de {{ eur($event->budget) }} par cadeau @endif</p>
  @if ($canEdit)
  <div class="inline-forms">
    <a class="btn small" href="{{ route('events.edit', $event) }}">{{ icon('edit') }} Modifier</a>
    <form method="post" action="{{ route('events.archive', $event) }}"
          @unless ($event->isArchived()) data-confirm="Archiver l'événement ? Les listes resteront consultables, mais plus personne ne pourra les modifier ni réserver." @endunless>@csrf
      <button class="link">{{ $event->isArchived() ? "Rouvrir l'événement" : "Archiver l'événement" }}</button></form>
  </div>
  @endif
</section>

@if ($draw)
  @php($drawLabel = $event->mode === 'draw' ? 'ta personne' : 'ton étoile')
  <section class="card draw-card">
    <p class="hero-kicker">{{ $event->mode === 'draw' ? 'Tirage au sort' : 'Tirage des étoiles' }}</p>
    @if ($draw->mine && $draw->mine->revealed_at)
      <h2>Tu offres à {{ $draw->mine->receiver->name }} {{ $event->mode === 'draw' ? '' : '(ton étoile)' }}</h2>
      <p class="muted">{{ $event->mode === 'draw'
          ? 'Tu ne vois que sa liste, et personne ne sait que c\'est toi.'.($event->budget !== null ? ' Budget : '.eur($event->budget).'.' : '')
          : 'Prévois-lui un plus beau cadeau. Personne d\'autre ne le sait, pas même l\'organisateur.' }}</p>
      <a class="btn small primary" href="{{ route('lists.show', [$event, $draw->mine->receiver_id]) }}">Voir sa liste</a>
    @elseif ($draw->mine)
      <h2>Le tirage est fait !</h2>
      <p class="muted">Découvre {{ $drawLabel }}, et garde le secret : même l'organisateur ne sait pas qui a tiré qui.</p>
      <form method="post" action="{{ route('events.reveal', $event) }}">@csrf<button class="btn primary">Découvrir {{ $drawLabel }}</button></form>
    @elseif ($draw->drawn)
      <h2>Tu ne participes pas à ce tirage</h2>
    @else
      <h2>Le tirage n'a pas encore eu lieu</h2>
      <p class="muted">{{ plural($draw->participants, 'participant') }}. {{ $canEdit ? 'Lance-le quand tout le monde est là : chacun découvrira ensuite sa personne.' : 'L\'organisateur le lancera quand tout le monde sera là.' }}</p>
    @endif
    @if ($canEdit && ! $event->isArchived())
      <div class="draw-admin">
        @if ($draw->drawn)
          <p class="muted">{{ $draw->status->revealed }} sur {{ $draw->status->drawn }} ont découvert leur personne. Tu ne vois pas les paires, c'est voulu.</p>
        @endif
        @if (! $draw->drawn || $draw->canRedraw)
          <form method="post" action="{{ route('events.draw', $event) }}" @if ($draw->drawn) data-confirm="Relancer le tirage ? Les paires actuelles seront remplacées." @endif>@csrf
            <button @class(['btn', 'small', 'primary' => ! $draw->drawn])>{{ $draw->drawn ? 'Relancer le tirage' : 'Lancer le tirage' }}</button></form>
        @endif
      </div>
    @endif
  </section>
@endif

@if ($guestLink !== null)
  <section class="card guest-card">
    <p class="hero-kicker">Invités sans compte</p>
    @if ($guestLink)
      <h2>Le lien pour tes invités</h2>
      <p class="muted">Avec ce lien, on voit les listes publiées des personnes fêtées et on réserve avec son prénom, sans créer de compte. Personne ne voit qui offre quoi.</p>
      <div class="copy-row">
        <input type="text" readonly value="{{ $guestLink }}" aria-label="Lien des invités">
        <button type="button" class="btn small" data-copy="{{ $guestLink }}">Copier</button>
      </div>
      <div class="inline-forms">
        <form method="post" action="{{ route('events.guests', $event) }}" data-confirm="Créer un nouveau lien ? L'ancien ne fonctionnera plus.">@csrf<button class="link">Nouveau lien</button></form>
        <form method="post" action="{{ route('events.guests', $event) }}">@csrf<input type="hidden" name="state" value="off"><button class="link">Couper le lien</button></form>
      </div>
    @else
      <h2>Ouvrir la liste aux invités</h2>
      <p class="muted">Tous tes invités n'ont pas de compte ? Crée un lien à leur envoyer : ils verront la liste publiée et réserveront avec leur prénom.</p>
      <form method="post" action="{{ route('events.guests', $event) }}">@csrf<button class="btn small primary">Créer le lien des invités</button></form>
    @endif
  </section>
@endif

@if ($event->mode === 'surprise')
<h2 class="section-title">Le cadeau</h2>
<p class="muted">{{ $event->recipients->pluck('name')->join(', ') }} ne voit pas cet événement. Proposez le cadeau, puis chacun indique sa part.</p>
<div class="people">
@foreach ($others as $p)
  <a class="person" href="{{ route('lists.show', [$event, $p->user]) }}">
    <span class="avatar av-{{ $p->user->id % 6 }}" aria-hidden="true">{{ initial($p->user->name) }}</span>
    <span class="person-main">
      <strong>Le cadeau pour {{ $p->user->name }}</strong>
      <span class="muted">{{ $p->count ? plural($p->count, 'cadeau proposé', 'cadeaux proposés') : 'Aucun cadeau proposé pour l\'instant' }}</span>
    </span>
  </a>
@endforeach
</div>
@else
<div class="home-duo">
@if ($mine)
  <section @class(['advent-block', 'list-block', 'is-draft' => $mine->count && ! $mine->published])>
    <span class="advent-block-num" aria-hidden="true">{{ initial($me->name) }}</span>
    <div class="advent-block-main">
      <p class="hero-kicker">Ma liste
        @if ($mine->count)<span class="state state-{{ $mine->published ? 'live' : 'draft' }}">{{ $mine->published ? 'Publiée' : 'Brouillon' }}</span>@endif</p>
      @if (! $mine->count)
        <h2>Ma liste est encore vide</h2>
        <p class="muted">Donne quelques pistes à tes proches. Rien n'est visible tant que tu ne l'as pas publiée.</p>
        @unless ($event->isArchived())<a class="btn primary" href="{{ route('lists.show', [$event, $me]) }}">Ajouter mes premières envies</a>@endunless
      @elseif (! $mine->published)
        <h2>{{ plural($mine->count, 'envie') }}, pas encore publiée{{ $mine->count > 1 ? 's' : '' }}</h2>
        <p class="muted">Personne ne voit ta liste pour l'instant. Complète-la à ton rythme, puis publie-la quand elle est prête.</p>
        <a class="btn small" href="{{ route('lists.show', [$event, $me]) }}">La compléter et la publier</a>
      @else
        <h2>{{ plural($mine->count, 'envie') }} sur ma liste</h2>
        <p class="muted">{{ $event->mode === 'draw' ? 'Seule la personne qui t\'a tiré au sort la voit' : 'Tes proches piochent dedans' }} : garde-la à jour, et précise tailles, couleurs et modèles.</p>
        <a class="btn small" href="{{ route('lists.show', [$event, $me]) }}">Voir et compléter ma liste</a>
      @endif
    </div>
  </section>
@endif
</div>

@if ($kids->isNotEmpty())
<h2 class="section-title">Les listes que tu gères</h2>
<p class="muted kids-intro">Tu remplis et publies {{ $kids->count() > 1 ? 'ces listes' : 'cette liste' }} à la place de {{ $kids->count() > 1 ? 'tes enfants' : 'ton enfant' }}.
  Contrairement à ta propre liste, tu y vois aussi ce qui est réservé : pratique pour éviter les doublons avec tes propres cadeaux.</p>
<div class="home-duo kids">
@foreach ($kids as $k)
  <section @class(['advent-block', 'kid-block', 'is-draft' => $k->count && ! $k->published])>
    <span class="avatar big av-{{ $k->user->id % 6 }}" aria-hidden="true">{{ initial($k->user->name) }}</span>
    <div class="advent-block-main">
      <p class="hero-kicker">Liste de {{ $k->user->name }}
        @if ($k->count)<span class="state state-{{ $k->published ? 'live' : 'draft' }}">{{ $k->published ? 'Publiée' : 'Brouillon' }}</span>@endif</p>
      @if (! $k->count)
        <h2>Encore vide</h2>
        <p class="muted">Ajoute les envies de {{ $k->user->name }} : rien n'est visible tant que tu ne publies pas sa liste.</p>
      @elseif (! $k->published)
        <h2>{{ plural($k->count, 'envie') }}, pas encore publiée{{ $k->count > 1 ? 's' : '' }}</h2>
        <p class="muted">Personne ne voit encore la liste de {{ $k->user->name }}. Publie-la quand elle est prête.</p>
      @else
        <h2>{{ plural($k->count, 'envie') }}</h2>
        <p class="muted">{{ $k->free ? plural($k->free, 'encore libre', 'encore libres').', le reste est déjà réservé.' : 'Tout est réservé : pense à ajouter quelques idées.' }}</p>
      @endif
      <a class="btn small" href="{{ route('lists.show', [$event, $k->user]) }}">{{ $k->count ? 'Voir sa liste' : 'Remplir sa liste' }}</a>
    </div>
  </section>
@endforeach
</div>
@endif

@if ($others->isNotEmpty())
<h2 class="section-title">Les listes de tes proches</h2>
<p class="muted">{{ plural($ready, 'liste publiée', 'listes publiées') }} sur {{ $total }}.</p>
<div class="people">
@foreach ($others as $p)
  <a @class(['person', 'is-draft' => ! $p->published]) href="{{ route('lists.show', [$event, $p->user]) }}">
    <span class="avatar av-{{ $p->user->id % 6 }}" aria-hidden="true">{{ initial($p->user->name) }}</span>
    <span class="person-main">
      <strong>{{ $p->user->name }}</strong>
      @if (! $p->published)
        <span class="state state-draft">En préparation</span>
        <span class="muted">{{ $p->count ? plural($p->count, 'idée secrète', 'idées secrètes').' en attendant' : 'Sa liste arrive bientôt' }}</span>
      @else
        <span class="muted">{{ plural($p->count, 'envie') }}</span>
        @if ($p->free)<span class="person-free">{{ plural($p->free, 'encore libre', 'encore libres') }}</span>
        @else<span class="muted">Tout est réservé</span>@endif
      @endif
    </span>
  </a>
@endforeach
</div>
@elseif ($event->mode === 'everyone')
  <p class="card empty">Personne d'autre dans tes cercles pour l'instant. <a href="{{ route('circles.index') }}">Invite tes proches</a> pour qu'ils préparent leur liste.</p>
@endif
@endif
@endsection
