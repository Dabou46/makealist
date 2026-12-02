@extends('layouts.app', ['title' => $event->name])
@section('content')
@php $priorities = \App\Http\Controllers\ItemController::PRIORITIES; @endphp
<section class="hero">
  <p class="hero-kicker">{{ $event->typeLabel() }} · liste des invités</p>
  <h1>{{ $event->name }}</h1>
  <p class="hero-text">@include('partials.when')</p>
  @if ($preview)
    <p class="hint">Aperçu de ce que voient tes invités. Tu ne vois pas ce qui est réservé : la surprise reste entière.</p>
  @else
    <p class="hero-text">Choisis un cadeau et réserve-le avec ton prénom : personne d'autre ne pourra le prendre, et
      {{ $lists->count() > 1 ? 'les personnes fêtées ne sauront' : $lists->first()?->owner->name.' ne saura' }} pas qui offre quoi{{ $event->type === 'wedding' ? ' avant le mariage (ensuite, ton prénom et ton mot les aideront pour les remerciements)' : '' }}. Pas besoin de compte.</p>
  @endif
</section>

@if ($lists->isEmpty())
  <p class="card empty">La liste n'est pas encore publiée. Reviens un peu plus tard !</p>
@endif

@foreach ($lists as $list)
  @if ($lists->count() > 1)<h2 class="section-title">La liste de {{ $list->owner->name }}</h2>@endif
  <div class="items">
  @foreach ($list->items as $it)
    @php
      $status = $preview ? null : \App\Domain\ItemStatus::of($it);
      $left = \App\Domain\ItemStatus::remaining($it);
      $multi = $it->quantity > 1;
      $sum = $it->reservations->sum(fn ($r) => (float) $r->amount);
      $open = $status && \App\Domain\ItemStatus::isAvailable($it) && ! ($status === 'group_closed');
      $labels = ['free' => ['free', $it->group_only ? 'Cagnotte' : 'Libre'], 'partly' => ['group', 'Encore '.$left.' sur '.$it->quantity],
                 'taken' => ['taken', 'Déjà réservé'], 'group_open' => ['group', 'Cagnotte'], 'group_closed' => ['taken', 'Cagnotte complète']];
      [$tone, $label] = $status ? $labels[$status] : [null, null];
      $dialog = 'g-dlg-'.$it->id;
    @endphp
    <article @class(['item', 'st-'.$status => $status]) id="envie-{{ $it->id }}">
      <div class="item-top">
        @if ($it->image_url)
          <span class="thumb"><img class="item-img" src="{{ $it->image_url }}" alt="" loading="lazy" referrerpolicy="no-referrer"></span>
        @else
          <span class="thumb thumb-empty prio-bg-{{ $it->priority ?? 2 }}" aria-hidden="true">{{ icon('gift') }}</span>
        @endif
        <div class="item-head">
          <h2>{{ $it->title }}</h2>
          <p class="item-price">@if ($it->price !== null)<strong>{{ eur($it->price) }}</strong>@endif @if ($it->shop)<span>{{ $it->shop }}</span>@endif</p>
        </div>
        @if ($status)<span class="badge-status bs-{{ $tone }}">{{ $label }}</span>@endif
      </div>
      <p class="tags">
        @if ($status)<span class="badge-status in-tags bs-{{ $tone }}">{{ $label }}</span>@endif
        <span class="tag prio-{{ $it->priority }}">{{ $priorities[$it->priority] ?? '' }}</span>
        @if ($multi && ! $status)<span class="tag">{{ $it->quantity }} exemplaires</span>@endif
      </p>
      @if ($it->description)<p class="desc" data-clamp>{!! nl2br(e($it->description)) !!}</p>@endif
      @if ($it->group_only && $status && $it->price !== null && (float) $it->price > 0)
        @php($pct = min(100, (int) round($sum / (float) $it->price * 20) * 5))
        <div class="group-box">
          <div class="xp group-bar"><span class="xp-fill w-{{ $pct }}"></span></div>
          <p class="muted"><strong>{{ eur($sum) ?: '0 €' }}</strong> réunis sur {{ eur($it->price) }}</p>
        </div>
      @endif
      <div class="item-fill"></div>
      <div class="item-foot">
        <div class="item-links">
          @if ($it->url)<a class="icon-btn" href="{{ $it->url }}" target="_blank" rel="noopener noreferrer">{{ icon('external') }}<span>Voir l'article</span></a>@endif
        </div>
        @if ($open)
        <div class="item-actions">
          <button type="button" class="btn small primary" data-dialog="{{ $dialog }}">{{ $it->group_only ? 'Participer' : ($multi ? "J'en offre" : 'Je l’offre') }}</button>
        </div>
        @endif
      </div>
      @if ($open)
      <dialog class="dialog" id="{{ $dialog }}" aria-labelledby="{{ $dialog }}-t">
        <form method="post" action="{{ route('guests.reserve', [$token, $it]) }}" class="form">@csrf
          <p class="hero-kicker">{{ $it->group_only ? 'Cagnotte' : 'Réserver' }}</p>
          <h2 id="{{ $dialog }}-t">{{ $it->title }}</h2>
          <label>Ton prénom <input name="guest_name" required maxlength="80" autocomplete="given-name" value="{{ old('guest_name') }}"></label>
          @if ($multi)
            <label>Combien en offres-tu ?
              <select name="quantity">@for ($n = 1; $n <= $left; $n++)<option value="{{ $n }}">{{ $n }}</option>@endfor</select></label>
          @endif
          @if ($it->group_only)
            <label>Ta participation (€) <input name="amount" inputmode="decimal" required placeholder="ex. 30"></label>
          @endif
          <label>Ton e-mail <small>Facultatif : pour recevoir le lien qui permet d'annuler.</small>
            <input type="email" name="guest_email" maxlength="190" autocomplete="email" value="{{ old('guest_email') }}"></label>
          <label>Un mot <small>Facultatif. {{ $event->type === 'wedding' ? 'Les mariés le liront après le mariage, avec ton prénom.' : 'Jamais montré aux personnes fêtées.' }}</small>
            <input name="note" maxlength="255"></label>
          <div class="dialog-actions">
            <button type="button" class="btn" data-close>Annuler</button>
            <button class="btn primary">{{ $it->group_only ? 'Participer' : 'Réserver' }}</button>
          </div>
        </form>
      </dialog>
      @endif
    </article>
  @endforeach
  </div>
@endforeach
@endsection
