@extends('layouts.app', ['title' => 'Mes achats'])
@section('content')
<div class="page-head">
  <div><h1>Mes achats</h1>@if ($current)<p class="muted">{{ $current->name }}</p>@endif</div>
</div>

@if ($events->count() > 1)
<div class="filters" role="group" aria-label="Choisir l'événement">
  @foreach ($events as $e)
    <a @class(['chip', 'is-on' => $current && $e->is($current)]) href="{{ route('purchases', ['evenement' => $e->id]) }}">{{ $e->name }}</a>
  @endforeach
</div>
@endif

@if ($byOwner->isEmpty())
  <p class="card empty">Rien de réservé pour l'instant. <a href="{{ route('home') }}">Va jeter un œil aux listes</a>, les meilleures idées partent vite.</p>
@else
  <p class="totals">
    <span>Budget prévu <strong>{{ eur($total) ?: '0 €' }}</strong></span>
    <span>Déjà acheté <strong>{{ eur($bought) ?: '0 €' }}</strong></span>
  </p>

  @foreach ($byOwner as $ownerName => $rows)
  <section class="card">
    <h2>Pour {{ $ownerName }}</h2>
    <ul class="plain buys">
      @foreach ($rows as $r)
        @php($item = $r->item)
        @php($list = $item->giftList)
        @php($readOnly = $list->event->isArchived())
      <li @class(['is-gone' => $item->trashed(), 'is-bought' => $r->purchased_at])>
        <div class="buy-main">
          <a href="{{ route('lists.show', [$list->event_id, $list->owner_id]) }}#envie-{{ $item->id }}">{{ $item->title }}</a>
          <span class="muted">
            {{ $r->kind === 'part' ? 'Cadeau commun'.($item->group_closed ? ' (complet)' : ' (en cours)').' · ma part ' : '' }}
            {{ $cost($r) ? eur($cost($r)) : 'prix non précisé' }}
            {{ $item->shop ? ' · '.$item->shop : '' }}
            @if ($item->url) · <a href="{{ $item->url }}" target="_blank" rel="noopener noreferrer">article</a>@endif
          </span>
          @if ($item->trashed())<span class="tag warn">Retirée de la liste par son auteur</span>
          @elseif (! $item->is_secret && ! $list->isPublished())<span class="tag warn">Liste masquée pour le moment — ta réservation est conservée</span>@endif
        </div>
        @unless ($readOnly)
        <div class="inline-forms">
          @unless ($item->trashed())
          <form method="post" action="{{ route('reservations.purchased', $r) }}">@csrf
            <button class="btn small">{{ $r->purchased_at ? 'Acheté ✓' : 'Marquer acheté' }}</button></form>
          @endunless
          <form method="post" action="{{ route('items.release', $item->id) }}" data-confirm="Libérer cette réservation ?">@csrf
            <input type="hidden" name="back" value="achats">
            <button class="btn small">Libérer</button></form>
        </div>
        @endunless
      </li>
      @endforeach
    </ul>
  </section>
  @endforeach
@endif
@endsection
