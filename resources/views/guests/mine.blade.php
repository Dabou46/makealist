@extends('layouts.app', ['title' => 'Ma réservation'])
@section('content')
<section class="card narrow">
  <p class="hero-kicker">{{ $event->name }}</p>
  <h1>Ma réservation</h1>
  <p>Merci {{ $reservation->guest_name }} ! Tu offres <strong>{{ $item->title }}</strong>@if ($reservation->amount !== null) (participation de {{ eur($reservation->amount) }})@endif @if ($reservation->quantity > 1) ({{ $reservation->quantity }} exemplaires)@endif.</p>
  @if ($item->url)<p><a href="{{ $item->url }}" target="_blank" rel="noopener noreferrer">Voir l'article</a></p>@endif
  <p class="hint">Garde ce lien (ajoute-le à tes favoris{{ $reservation->guest_email ? ', ou retrouve-le dans l’e-mail qu’on vient de t’envoyer' : '' }}) : c'est le seul moyen de revoir ou d'annuler ta réservation.</p>
  <div class="copy-row">
    <input type="text" readonly value="{{ url()->current() }}" aria-label="Mon lien personnel">
    <button type="button" class="btn small" data-copy="{{ url()->current() }}">Copier</button>
  </div>
  <div class="inline-forms">
    <a class="btn" href="{{ route('guests.show', $token) }}">Revenir à la liste</a>
    <form method="post" action="{{ route('guests.cancel', [$token, $key]) }}" data-confirm="Annuler ta réservation ? L'envie redeviendra libre pour les autres invités.">@csrf @method('delete')
      <button class="link">Annuler ma réservation</button></form>
  </div>
</section>
@endsection
