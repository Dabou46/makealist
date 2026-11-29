@extends('layouts.app', ['title' => $circle->name])
@section('content')
@php($me = auth()->user())
<div class="page-head">
  <div>
    <p class="kicker-line"><a href="{{ route('circles.index') }}">Mes cercles</a></p>
    <h1>{{ $circle->name }}</h1>
    <p class="muted">{{ plural($adults->count(), 'adulte') }}@if ($children->isNotEmpty()) · {{ plural($children->count(), 'enfant') }}@endif @if ($pending->isNotEmpty()) · {{ plural($pending->count(), 'invitation') }} en attente @endif</p>
  </div>
  <a class="btn primary" href="{{ route('events.create') }}">{{ icon('plus') }} Nouvel événement</a>
</div>

@if ($events->isNotEmpty())
<div class="events">
  @foreach ($events as $event)
    <a class="event-card" href="{{ route('events.show', $event) }}">
      @include('partials.event-date')
      <span class="event-main"><strong>{{ $event->name }}</strong><span class="muted">@include('partials.when')</span></span>
    </a>
  @endforeach
</div>
@endif

<section class="card">
  <div class="member-group-head"><h2>Membres</h2></div>
  @foreach ($adults as $m)
    <div class="member">
      <span class="avatar av-{{ $m->id % 6 }}" aria-hidden="true">{{ initial($m->name) }}</span>
      <div class="member-main">
        <p class="member-name"><strong>{{ $m->name }}</strong>
          @if ($m->is($me))<span class="tag">toi</span>@endif
          @if ($m->pivot->role === 'organizer')<span class="tag organizer">organisateur</span>@endif
          @if ($isOrganizer && in_array($m->id, $rights))<span class="tag right" title="Voit qui offre quoi, sauf sur ses propres listes">qui offre quoi</span>@endif
        </p>
        @if ($isOrganizer && $m->email)<p class="member-info muted">{{ $m->email }}</p>@endif
      </div>
      @if ($isOrganizer || $m->is($me))
      <div class="member-actions">
        <details class="menu">
          <summary class="btn small">Gérer</summary>
          <div class="menu-list">
            @if ($isOrganizer)
              <form method="post" action="{{ route('circles.members.organizer', [$circle, $m]) }}">@csrf
                <button>{{ $m->pivot->role === 'organizer' ? "Retirer le rôle d'organisateur" : 'Nommer organisateur' }}<small>Peut inviter et gérer les membres.</small></button></form>
              <form method="post" action="{{ route('circles.members.right', [$circle, $m]) }}">@csrf
                <button>{{ in_array($m->id, $rights) ? 'Retirer « Qui offre quoi »' : 'Accorder « Qui offre quoi »' }}<small>Voir qui a réservé quoi dans ce cercle, jamais sur ses propres listes.</small></button></form>
            @endif
            <form method="post" action="{{ route('circles.members.remove', [$circle, $m]) }}"
                  data-confirm="{{ $m->is($me) ? 'Quitter ce cercle ?' : 'Retirer '.$m->name.' du cercle ?' }}">@csrf @method('delete')
              <button>{{ $m->is($me) ? 'Quitter le cercle' : 'Retirer du cercle' }}</button></form>
          </div>
        </details>
      </div>
      @endif
    </div>
  @endforeach

  @if ($pending->isNotEmpty())
    <h3 class="section-title">Invitations en attente</h3>
    @foreach ($pending as $inv)
      <div class="member">
        <span class="avatar av-5" aria-hidden="true">{{ initial($inv->name) }}</span>
        <div class="member-main">
          <p class="member-name"><strong>{{ $inv->name }}</strong><span class="tag warn">invitation envoyée</span></p>
          <p class="member-info muted">@if ($isOrganizer){{ $inv->email }} · @endif le {{ date_fr($inv->sent_at) }}</p>
        </div>
        @if ($isOrganizer)
        <div class="member-actions">
          <form method="post" action="{{ route('circles.invite', $circle) }}">@csrf
            <input type="hidden" name="name" value="{{ $inv->name }}"><input type="hidden" name="email" value="{{ $inv->email }}">
            <button class="btn small">Renvoyer</button></form>
          <form method="post" action="{{ route('circles.invitations.cancel', [$circle, $inv->id]) }}" data-confirm="Annuler l'invitation de {{ $inv->name }} ?">@csrf @method('delete')
            <button class="link">Annuler</button></form>
        </div>
        @endif
      </div>
    @endforeach
  @endif
</section>

<section class="card">
  <h2>Enfants</h2>
  <p class="muted">Un enfant n'a pas de compte : ses parents remplissent et publient sa liste, et y voient ce qui est réservé.</p>
  @foreach ($children as $child)
    <div class="member">
      <span class="avatar av-{{ $child->id % 6 }}" aria-hidden="true">{{ initial($child->name) }}</span>
      <div class="member-main">
        <p class="member-name"><strong>{{ $child->name }}</strong></p>
        <p class="member-info muted">Liste gérée par {{ $child->guardians->pluck('name')->join(', ', ' et ') }}</p>
      </div>
      @if (in_array($child->id, $myChildren))
      <div class="member-actions">
        <details class="menu">
          <summary class="btn small">Gérer</summary>
          <div class="menu-list">
            @php($others = $adults->reject(fn ($a) => $child->guardians->contains('id', $a->id)))
            @if ($others->isNotEmpty())
            <form method="post" action="{{ route('circles.children.guardian', [$circle, $child]) }}">@csrf
              <p>Ajouter un co-parent</p>
              @foreach ($others as $a)<button name="guardian_id" value="{{ $a->id }}">{{ $a->name }}</button>@endforeach
            </form>
            @endif
            <form method="post" action="{{ route('circles.members.remove', [$circle, $child]) }}" data-confirm="Retirer {{ $child->name }} de ce cercle ?">@csrf @method('delete')
              <button>Retirer de ce cercle</button></form>
          </div>
        </details>
      </div>
      @endif
    </div>
  @endforeach
  @php($elsewhere = $me->children()->whereNotIn('users.id', $children->pluck('id'))->get())
  <form method="post" action="{{ route('circles.children.store', $circle) }}" class="inline-forms">
    @csrf
    <input name="name" required maxlength="80" placeholder="Prénom de l'enfant" aria-label="Prénom de l'enfant">
    <button class="btn small">{{ icon('plus') }} Ajouter un enfant</button>
  </form>
  @if ($elsewhere->isNotEmpty())
  <form method="post" action="{{ route('circles.children.attach', $circle) }}" class="inline-forms">
    @csrf
    <span class="muted">Ou ajouter un enfant que tu gères déjà :</span>
    @foreach ($elsewhere as $k)<button class="chip" name="child_id" value="{{ $k->id }}">{{ $k->name }}</button>@endforeach
  </form>
  @endif
</section>

@if ($isOrganizer)
<section class="card">
  <h2>Inviter quelqu'un</h2>
  <p class="muted">Ton proche reçoit un e-mail avec un lien personnel, valable 14 jours : un clic et il fait partie du cercle, sans mot de passe.</p>
  @foreach ($errors->all() as $error)<p class="error">{{ $error }}</p>@endforeach
  <form method="post" action="{{ route('circles.invite', $circle) }}" class="form">
    @csrf
    <div class="row">
      <label>Prénom <input name="name" required maxlength="80" value="{{ old('name') }}"></label>
      <label>Adresse e-mail <input type="email" name="email" required maxlength="190" value="{{ old('email') }}"></label>
    </div>
    <div><button class="btn primary">Envoyer l'invitation</button></div>
  </form>
</section>

<details class="settings">
  <summary>Renommer le cercle</summary>
  <form method="post" action="{{ route('circles.update', $circle) }}" class="inline-forms">@csrf @method('patch')
    <input name="name" required maxlength="80" value="{{ $circle->name }}" aria-label="Nom du cercle">
    <button class="btn small">Renommer</button>
  </form>
</details>
@endif
@endsection
