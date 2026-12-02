@extends('layouts.app', ['title' => 'Accueil'])
@section('content')
<section class="hero">
  <p class="hero-kicker">Content de te revoir</p>
  <h1>Bonjour {{ $me->name }}</h1>
  <p class="hero-text">
    @if ($circles->isEmpty())
      Pour commencer, crée un cercle (ta famille, tes amis…) et invites-y tes proches.
    @elseif ($events->isEmpty())
      Aucun événement en cours. Lance le prochain : un Noël, un anniversaire, ou une liste permanente.
    @else
      {{ plural($events->count(), 'événement') }} en cours dans tes cercles.
    @endif
  </p>
  @if ($circles->isEmpty())
    <div class="inline-forms"><a class="btn primary" href="{{ route('circles.create') }}">Créer mon premier cercle</a></div>
  @else
    {{-- Démarrage rapide : chaque occasion pré-remplit le formulaire du nouvel événement. --}}
    <div class="quick-start" aria-label="Nouvel événement">
      @foreach (\App\Domain\EventTypes::labels() as $type => $label)
        <a href="{{ route('events.create', ['type' => $type]) }}">@include('partials.occasion-icon', ['type' => $type]) {{ $label }}</a>
      @endforeach
    </div>
  @endif
</section>

@if ($notifications->isNotEmpty())
<section class="card notice">
  <h2>À vérifier</h2>
  <ul class="plain">
    @foreach ($notifications as $n)
      <li>{{ $n->data['message'] ?? '' }} @if (! empty($n->data['link']))<a href="{{ $n->data['link'] }}">Voir</a>@endif</li>
    @endforeach
  </ul>
  <form method="post" action="{{ route('notifications.read') }}" class="inline-forms">@csrf<button class="btn small">J'ai vu</button></form>
</section>
@endif

@if ($events->isNotEmpty())
<h2 class="section-title">Mes événements</h2>
<div class="events">
  @foreach ($events as $e)
    <a class="event-card" href="{{ route('events.show', $e->event) }}">
      @include('partials.event-date', ['event' => $e->event])
      <span class="event-main">
        <span class="event-type">{{ $e->event->typeLabel() }}</span>
        <strong>{{ $e->event->name }}</strong>
        <span class="muted">@include('partials.when', ['event' => $e->event])</span>
        @if ($e->canHaveList)
          @if (! $e->count)
            <span class="state state-draft">Ma liste est à remplir</span>
          @elseif ($e->list?->isPublished())
            <span class="state state-live">Ma liste est publiée · {{ plural($e->count, 'envie') }}</span>
          @else
            <span class="state state-draft">Ma liste : brouillon · {{ plural($e->count, 'envie') }}</span>
          @endif
        @endif
      </span>
    </a>
  @endforeach
</div>
@endif

@if ($circles->isNotEmpty())
<h2 class="section-title">Mes cercles</h2>
<div class="circle-list">
  @foreach ($circles as $c)
    <a class="circle-card" href="{{ route('circles.show', $c) }}">
      <strong>{{ $c->name }}</strong>
      <span class="muted">{{ plural($c->members_count, 'membre') }}@if ($c->pivot->role === 'organizer') · tu l'organises @endif</span>
    </a>
  @endforeach
</div>
@else
<section class="card onboarding">
  <h2>Comment ça marche ?</h2>
  <ol>
    <li><strong>Crée un cercle</strong> : ta famille, tes amis, tes collègues…</li>
    <li><strong>Invite tes proches</strong> par e-mail, et ajoute les enfants dont tu gères la liste.</li>
    <li><strong>Lance un événement</strong> (Noël, anniversaire…) : chacun prépare sa liste, puis la publie.</li>
    <li><strong>Réserve</strong> sur les listes des autres. Sur la tienne, tu ne vois jamais qui offre quoi.</li>
  </ol>
  <a class="btn primary" href="{{ route('circles.create') }}">Créer mon premier cercle</a>
</section>
@endif

<details class="settings">
  <summary>Réglages</summary>
  <div class="card">
  <form method="post" action="{{ route('preferences') }}" class="form">
    @csrf
    <label class="check"><input type="checkbox" name="notify_email" value="1" @checked($me->notify_email)>
      Recevoir les annonces et rappels par e-mail</label>
    <div><button class="btn small">Enregistrer</button></div>
  </form>
  </div>
</details>
@endsection
