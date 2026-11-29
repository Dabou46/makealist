@extends('layouts.app', ['title' => 'Invitation'])
@section('content')
<section class="card narrow center">
@if ($invitation)
  <p class="hero-kicker">Invitation</p>
  <h1>Bonjour {{ $invitation->name }} !</h1>
  <p><strong>{{ $by?->name }}</strong> t'invite à rejoindre le cercle <strong>« {{ $circle->name }} »</strong>.</p>
  <p class="muted">Pas de compte à créer, pas de mot de passe : un clic et tu y es.</p>
  <form method="post" action="{{ route('invitations.accept', $token) }}">
    @csrf
    <button class="btn primary">Rejoindre « {{ $circle->name }} »</button>
  </form>
@else
  <h1>Invitation expirée</h1>
  <p>Ce lien a déjà servi ou n'est plus valable. Demande à la personne qui t'a invité de t'en renvoyer un.</p>
  <p><a class="btn" href="{{ route('login') }}">J'ai déjà un compte</a></p>
@endif
</section>
@endsection
