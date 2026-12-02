@extends('layouts.app', ['title' => $isSelf ? 'Ma liste' : 'Liste de '.$owner->name])
@section('content')
@php
  $me = auth()->user();
  $showRes = ! $isSelf;
  $newUrl = route('items.create', $list);
  $surprise = $event->mode === \App\Models\Event::MODE_SURPRISE;
@endphp
<p class="kicker-line"><a href="{{ route('events.show', $event) }}">{{ $event->name }}</a> · @include('partials.when')
  @if ($event->budget !== null) · Budget : {{ eur($event->budget) }}@endif</p>
<div class="list-head">
  <span class="avatar big av-{{ $owner->id % 6 }}" aria-hidden="true">{{ initial($owner->name) }}</span>
  <h1>{{ $surprise ? 'Le cadeau pour '.$owner->name : ($isSelf ? 'Ma liste' : 'Liste de '.$owner->name) }}</h1>
  @unless ($readOnly)
  <div class="head-actions">
    @if ($canManage)
      @if ($permanent)<a class="btn" href="{{ route('lists.pick', $list) }}">Piocher dans {{ $isSelf ? 'ma' : 'sa' }} liste permanente</a>@endif
      <a class="btn primary" href="{{ $newUrl }}">Ajouter une envie</a>
    @elseif ($surprise)
      <a class="btn primary" href="{{ $newUrl }}">Proposer un cadeau</a>
    @else
      <a class="btn" href="{{ $newUrl }}">Suggérer une idée secrète</a>
    @endif
  </div>
  @endunless
</div>

@if ($canManage && ! $readOnly && ! $surprise)
  @php $ownItems = $items->where('is_secret', false)->count(); @endphp
  @if (! $published)
  <div class="pub pub-draft">
    <div>
      <p class="pub-title"><span class="status-dot st-pending" aria-hidden="true"></span>{{ $list->status === 'hidden' ? 'Liste masquée' : 'Brouillon' }} — personne ne voit cette liste</p>
      <p>{{ $ownItems
          ? 'Prends ton temps pour la compléter. Quand elle est prête, publie-la : tes proches pourront alors la découvrir. Tu pourras toujours la compléter ensuite.'
          : "Ajoute tes envies tranquillement : rien n'est visible tant que tu n'as pas publié la liste." }}</p>
    </div>
    @if ($ownItems)
    <form method="post" action="{{ route('lists.publish', $list) }}" class="pub-form">@csrf<input type="hidden" name="state" value="1">
      <button class="btn primary">Publier {{ $isSelf ? 'ma' : 'la' }} liste</button>
      @unless ($list->announced_at)
      <label class="check"><input type="checkbox" name="notify" value="1" checked> Prévenir mes proches par e-mail</label>
      @endunless
    </form>
    @endif
  </div>
  @else
  <div class="pub pub-live">
    <p class="pub-title"><span class="status-dot st-active" aria-hidden="true"></span>Liste publiée — visible par tes proches<span class="pub-note">Tu peux continuer à l'enrichir : chaque ajout apparaît aussitôt.</span></p>
    <form method="post" action="{{ route('lists.publish', $list) }}"
          data-confirm="Masquer la liste ? Plus personne ne la verra jusqu'à ce que tu la republies. Les réservations déjà faites sont conservées.">@csrf
      <input type="hidden" name="state" value="0"><button class="link">Masquer temporairement</button></form>
  </div>
  @endif
@endif

@if ($surprise)
  <p class="hint">{{ $owner->name }} ne voit rien de cette page. Proposez le cadeau, puis chacun indique sa participation et coche sa part quand elle est versée{{ $event->organizer_id === $me->id ? ' (tu peux la cocher pour les autres si c\'est toi qui collectes)' : '' }}.</p>
  @if ($items->isEmpty())
    <p class="card empty">Aucun cadeau proposé pour l'instant. Une idée ? Propose-la : la cagnotte s'ouvre aussitôt.</p>
  @endif
@elseif ($isSelf && $givers->isEmpty())
  <p class="hint">Tu ne vois pas ce qui est réservé sur ta propre liste : la surprise reste entière.</p>
@elseif ($canManage)
  <p class="hint">Tu gères cette liste pour {{ $owner->name }} : tu peux y ajouter des envies et tu vois les réservations.</p>
@elseif (! $published)
  <p class="hint">{{ $owner->name }} prépare encore sa liste : elle apparaîtra ici dès sa publication.
    {{ $items->isNotEmpty() ? 'En attendant, voici les idées secrètes déjà glissées par tes proches.' : 'En attendant, tu peux y glisser une idée secrète.' }}</p>
@endif

@if ($items->isEmpty() && ($canManage || $published))
  <p class="card empty">{{ $isSelf
      ? "Ta liste est vide pour l'instant. Personne n'est devin : donne quelques pistes à tes proches !"
      : $owner->name." n'a pas encore ajouté d'envie. Un petit rappel au détour d'un repas ?" }}</p>
@endif

@php
  $freeCount = $showRes ? $items->filter(fn ($i) => \App\Domain\ItemStatus::isAvailable($i))->count() : 0;
@endphp
@if ($showRes && $items->count() > 3 && $freeCount && $freeCount < $items->count())
<div class="filters" role="group" aria-label="Filtrer les envies">
  <button type="button" class="chip is-on" data-items="all">Toutes · {{ $items->count() }}</button>
  <button type="button" class="chip" data-items="free">Encore libres · {{ $freeCount }}</button>
</div>
@endif

@if ($givers->isNotEmpty())
<section class="card givers">
  <p class="hero-kicker">Le mariage est passé</p>
  <h2>Qui vous a offert quoi</h2>
  <p class="muted">Pour vos remerciements : chaque cadeau réservé, avec le mot laissé par la personne.</p>
  <ul class="plain givers-list">
    @foreach ($givers as $g)
      <li><strong>{{ $g->title }}</strong>
        <span>@foreach ($g->reservations as $r){{ $visibility->giverName($r) }}@if ($r->amount !== null) ({{ eur($r->amount) }})@endif @if ($r->quantity > 1) ({{ $r->quantity }} ex.)@endif @if ($r->note)<em class="muted">« {{ $r->note }} »</em>@endif{{ $loop->last ? '' : ' · ' }}@endforeach</span></li>
    @endforeach
  </ul>
</section>
@endif

@if ($permanent && ! $canManage)
  <p class="muted permanent-link">{{ $owner->name }} a aussi une <a href="{{ route('lists.show', [$permanent->event_id, $owner->id]) }}">liste permanente</a>, où piocher d'autres idées.</p>
@endif

<div class="items">
  @foreach ($items as $it)
    @include('lists._item')
  @endforeach
</div>
@endsection
